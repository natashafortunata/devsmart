<?php

namespace App\Http\Controllers;

use App\Notifications\PasswordChangedNotification;
use App\Rules\StrongPassword;
use App\Services\SignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, SignatureService $signatures): View
    {
        $user = $request->user()->load('company', 'branch', 'area');

        return view('profile', [
            'user' => $user,
            'signatureImage' => $signatures->userSignatureDataUri($user),
            'personalWords' => StrongPassword::personalWords($user),
        ]);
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

        return redirect()->route('profile.edit')->with('success', 'Kata sandi berhasil diubah.');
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

        return back()->with('success', 'Tanda tangan tersimpan diperbarui.');
    }
}
