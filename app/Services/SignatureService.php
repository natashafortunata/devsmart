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

            throw ValidationException::withMessages([
                'password' => 'Kata sandi salah 3 kali. Akun dikunci; hubungi Admin untuk mengaktifkan kembali.',
            ]);
        }

        throw ValidationException::withMessages([
            'password' => 'Kata sandi salah. Sisa percobaan: '.(User::MAX_FAILED_ATTEMPTS - $attempts).'.',
        ]);
    }

    /**
     * Menyimpan tanda tangan yang digambar (data URL PNG) atau diunggah, lalu membuat catatan tanda tangan.
     *
     * @throws ValidationException
     */
    public function sign(Submission $submission, User $user, string $action, ?string $drawnSignature, ?UploadedFile $uploadedSignature, ?ApprovalStep $step = null): Signature
    {
        $path = 'signatures/'.Str::uuid().'.png';

        if ($uploadedSignature !== null) {
            $path = $uploadedSignature->storeAs('signatures', Str::uuid().'.'.$uploadedSignature->extension());
        } elseif ($drawnSignature !== null && preg_match('/^data:image\/png;base64,(.+)$/', $drawnSignature, $matches)) {
            Storage::put($path, base64_decode($matches[1]));
        } else {
            throw ValidationException::withMessages(['signature' => 'Tanda tangan wajib digambar atau diunggah.']);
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
