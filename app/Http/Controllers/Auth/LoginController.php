<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SingleDeviceSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login', ['maxFailedAttempts' => User::MAX_FAILED_ATTEMPTS]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request, SingleDeviceSession $devices): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], ['username' => 'username', 'password' => 'kata sandi']);

        $user = User::where('username', $credentials['username'])->first();

        if ($user?->isLocked()) {
            throw ValidationException::withMessages(['username' => 'Akun Anda terkunci karena '.User::MAX_FAILED_ATTEMPTS.' kali salah kata sandi. Hubungi Admin untuk mengaktifkan kembali.']);
        }

        if ($user === null || ! $user->is_active) {
            throw ValidationException::withMessages(['username' => 'Username tidak terdaftar atau tidak aktif.']);
        }

        if (! Hash::check($credentials['password'], $user->password)) {
            $attempts = $user->failed_attempts + 1;
            $user->forceFill(['failed_attempts' => $attempts, 'locked_at' => $attempts >= User::MAX_FAILED_ATTEMPTS ? now() : null])->save();

            throw ValidationException::withMessages([
                'password' => $user->isLocked() ? User::lockedMessage() : User::failedAttemptMessage($attempts),
            ]);
        }

        $user->forceFill(['failed_attempts' => 0])->save();
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        // Login terbaru menjadi satu-satunya perangkat aktif; perangkat lain dikeluarkan pada request berikutnya.
        $devices->claim($request, $user);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, SingleDeviceSession $devices): RedirectResponse
    {
        if ($request->user() !== null) {
            $devices->release($request, $request->user());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
