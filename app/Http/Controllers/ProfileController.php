<?php

namespace App\Http\Controllers;

use App\Notifications\PasswordChangedNotification;
use App\Rules\StrongPassword;
use App\Services\SignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman Pengaturan akun milik pengguna sendiri: menu Profil (nama), Tanda Tangan (tanda tangan tersimpan), dan Kata Sandi.
 */
class ProfileController extends Controller
{
    public const TAB_PROFILE = 'profil';

    public const TAB_SIGNATURE = 'tanda-tangan';

    public const TAB_PASSWORD = 'kata-sandi';

    public function edit(Request $request, SignatureService $signatures): Response
    {
        return $this->settings($request, $signatures, self::TAB_PROFILE);
    }

    public function editSignature(Request $request, SignatureService $signatures): Response
    {
        return $this->settings($request, $signatures, self::TAB_SIGNATURE);
    }

    public function editPassword(Request $request, SignatureService $signatures): Response
    {
        return $this->settings($request, $signatures, self::TAB_PASSWORD);
    }

    /**
     * Mengubah nama sendiri; tersimpan ke data pengguna (sama dengan Master Pengguna) dan tercatat di Log Audit.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
        ], ['name' => 'nama']);

        $request->user()->update(['name' => $data['name']]);

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil disimpan.');
    }

    /**
     * Mengganti kata sandi sendiri (termasuk kata sandi sementara pada login pertama) sesuai kriteria StrongPassword.
     * Log audit mencatatnya dengan nilai tersamar ***** dan hanya dapat dilihat Administrator.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', new StrongPassword($user)],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak sama dengan kata sandi baru.',
        ], ['current_password' => 'kata sandi saat ini', 'password' => 'kata sandi baru']);

        $user->update([
            'password' => $data['password'],
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        $user->notify(new PasswordChangedNotification(ipAddress: $request->ip()));

        return redirect()->route('profile.password.edit')->with('success', 'Kata sandi berhasil diubah.');
    }

    /**
     * Mengunggah atau mengganti tanda tangan tersimpan milik pengguna sendiri.
     */
    public function updateSignature(Request $request, SignatureService $signatures): RedirectResponse
    {
        $request->validate([
            'signature_file' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:'.SignatureService::MAX_UPLOAD_KB],
        ], [], ['signature_file' => 'gambar tanda tangan']);

        $signatures->storeUserSignature($request->user(), $request->file('signature_file'));

        return redirect()->route('profile.signature.edit')->with('success', 'Tanda tangan tersimpan diperbarui.');
    }

    private function settings(Request $request, SignatureService $signatures, string $tab): Response
    {
        $user = $request->user()->load('company', 'branch', 'area');

        return Inertia::render('Profile', [
            'tab' => $tab,
            'user' => [
                'name' => $user->name,
                'username' => $user->username,
                'initials' => $user->initials(),
                'mustChangePassword' => (bool) $user->must_change_password,
                'passwordChangedAt' => $user->password_changed_at ? tanggal($user->password_changed_at) : null,
                'details' => [
                    ['label' => 'Peran', 'value' => $user->roleLabel()],
                    ['label' => 'Jabatan', 'value' => $user->positionLabel()],
                    ['label' => 'Perusahaan', 'value' => $user->company?->name ?? 'Holding / Pusat'],
                    ['label' => 'Area', 'value' => $user->area?->name ?? '-'],
                    ['label' => 'Cabang', 'value' => $user->branch?->name ?? '-'],
                ],
            ],
            'signatureImage' => $tab === self::TAB_SIGNATURE ? $signatures->userSignatureDataUri($user) : null,
            'personalWords' => StrongPassword::personalWords($user),
            'minLength' => StrongPassword::MIN_LENGTH,
        ]);
    }
}
