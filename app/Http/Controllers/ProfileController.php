<?php

namespace App\Http\Controllers;

use App\Services\SignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request, SignatureService $signatures): View
    {
        $user = $request->user()->load('company', 'branch', 'area');

        return view('profile', [
            'user' => $user,
            'signatureImage' => $signatures->userSignatureDataUri($user),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], ['current_password' => 'kata sandi saat ini', 'password' => 'kata sandi baru']);

        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Kata sandi berhasil diubah.');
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
