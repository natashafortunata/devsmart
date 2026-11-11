<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], ['username' => 'username', 'password' => 'kata sandi']);

        $user = User::where('username', $credentials['username'])->orWhere('email', $credentials['username'])->first();

        if ($user?->isLocked()) {
            throw ValidationException::withMessages(['username' => 'Akun Anda terkunci karena 3 kali salah kata sandi. Hubungi Admin untuk mengaktifkan kembali.']);
        }

        if ($user === null || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            if ($user !== null && $user->is_active) {
                $attempts = $user->failed_attempts + 1;
                $user->forceFill(['failed_attempts' => $attempts, 'locked_at' => $attempts >= User::MAX_FAILED_ATTEMPTS ? now() : null])->save();

                if ($user->isLocked()) {
                    throw ValidationException::withMessages(['username' => 'Kata sandi salah 3 kali. Akun dikunci; hubungi Admin untuk mengaktifkan kembali.']);
                }
            }

            throw ValidationException::withMessages(['username' => 'Username atau kata sandi tidak sesuai.']);
        }

        $user->forceFill(['failed_attempts' => 0])->save();
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
