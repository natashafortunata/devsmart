<?php

namespace App\Services;

use App\Models\ApprovalStep;
use App\Models\Signature;
use App\Models\Submission;
use App\Models\User;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SignatureService
{
    /**
     * Batas ukuran unggah tanda tangan tersimpan (KB) = 5 MB.
     */
    public const MAX_UPLOAD_KB = 5120;

    /**
     * Memverifikasi kata sandi penanda tangan. Setelah 3 kali salah berturut-turut akun dikunci.
     *
     * @throws ValidationException
     */
    public function verifyPassword(User $user, string $password): void
    {
        if (Hash::check($password, $user->password)) {
            $user->forceFill(['failed_attempts' => 0])->save();

            return;
        }

        $attempts = $user->failed_attempts + 1;
        $user->forceFill([
            'failed_attempts' => $attempts,
            'locked_at' => $attempts >= User::MAX_FAILED_ATTEMPTS ? now() : null,
        ])->save();

        if ($user->isLocked()) {
            auth()->logout();

            throw ValidationException::withMessages(['password' => User::lockedMessage()]);
        }

        throw ValidationException::withMessages(['password' => User::failedAttemptMessage($attempts)]);
    }

    /**
     * Menyimpan (atau mengganti) tanda tangan tersimpan milik pengguna. File lama dihapus.
     */
    public function storeUserSignature(User $user, UploadedFile $file): void
    {
        $oldPath = $user->signature_path;
        $path = $file->storeAs('user-signatures', Str::uuid().'.'.$file->extension());

        $user->forceFill(['signature_path' => $path])->save();

        if (filled($oldPath) && $oldPath !== $path) {
            Storage::delete($oldPath);
        }
    }

    public function userSignatureDataUri(User $user): ?string
    {
        return $user->hasStoredSignature() ? $this->imageDataUri($user->signature_path) : null;
    }

    /**
     * Membuat catatan tanda tangan. Tanpa gambar (null) dipakai tanda tangan tersimpan pengguna;
     * gambar di layar (data URL PNG) hanya untuk pengaju. Gambar selalu disalin agar dokumen
     * yang sudah ditandatangani tidak berubah bila tanda tangan di profil diganti.
     *
     * @throws ValidationException
     */
    public function sign(Submission $submission, User $user, string $action, ?string $drawnSignature, ?ApprovalStep $step = null): Signature
    {
        if ($drawnSignature !== null) {
            if (! preg_match('/^data:image\/png;base64,(.+)$/', $drawnSignature, $matches)) {
                throw ValidationException::withMessages(['signature' => 'Tanda tangan yang digambar tidak valid. Gambar ulang tanda tangan.']);
            }

            $path = 'signatures/'.Str::uuid().'.png';
            Storage::put($path, base64_decode($matches[1]));
        } else {
            if (! $user->hasStoredSignature() || ! Storage::exists($user->signature_path)) {
                throw ValidationException::withMessages(['signature' => self::missingStoredSignatureMessage()]);
            }

            $path = 'signatures/'.Str::uuid().'.'.pathinfo($user->signature_path, PATHINFO_EXTENSION);
            Storage::copy($user->signature_path, $path);
        }

        return Signature::create([
            'submission_id' => $submission->id,
            'approval_step_id' => $step?->id,
            'user_id' => $user->id,
            'action' => $action,
            'signer_name' => $user->name,
            'signer_position' => $user->positionFor($step?->role),
            'image_path' => $path,
            'verification_code' => Str::upper(Str::random(24)),
            'signed_at' => now(),
        ]);
    }

    public static function missingStoredSignatureMessage(): string
    {
        return 'Belum ada tanda tangan tersimpan. Unggah tanda tangan di Pengaturan → Tanda Tangan atau minta Admin mengunggahnya di Master Pengguna.';
    }

    public function verificationUrl(Signature $signature): string
    {
        return route('verify.show', $signature->verification_code);
    }

    /**
     * QR code sebagai data URI PNG agar bisa dipakai di halaman web maupun PDF.
     */
    public function qrDataUri(string $content): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 4,
            'quietzoneSize' => 1,
        ]);

        return (new QRCode($options))->render($content);
    }

    public function imageDataUri(string $path): ?string
    {
        if (! Storage::exists($path)) {
            return null;
        }

        return 'data:'.(Storage::mimeType($path) ?: 'image/png').';base64,'.base64_encode(Storage::get($path));
    }
}
