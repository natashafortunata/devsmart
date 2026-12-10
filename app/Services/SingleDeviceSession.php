<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Satu akun hanya dapat dipakai di satu perangkat (desktop atau ponsel) pada satu waktu.
 *
 * Setiap login dengan kata sandi membuat token perangkat baru yang disimpan di sesi dan di akun. Perangkat yang
 * masuk lebih dulu memegang token lama, sehingga pada request berikutnya dikeluarkan dengan pesan perangkat lain.
 */
class SingleDeviceSession
{
    /**
     * Token perangkat per akun di sesi ini: [id user => token].
     */
    public const SESSION_KEY = 'device.tokens';

    /**
     * Penanda flash di halaman login untuk menampilkan popup "akun dipakai di perangkat lain".
     */
    public const FLASH_KEY = 'device_conflict';

    public function __construct(private ActivityLogger $logger) {}

    /**
     * Dipanggil setelah login berhasil: perangkat ini menjadi satu-satunya perangkat aktif akun tersebut.
     */
    public function claim(Request $request, User $user): void
    {
        $token = Str::random(64);

        $user->forceFill(['active_device_token' => $token])->save();
        $request->session()->put(self::SESSION_KEY.'.'.$user->getKey(), $token);
    }

    /**
     * Apakah akun ini sudah masuk di perangkat lain setelah sesi ini dibuat.
     * Sesi tanpa token (mis. sesi lama sebelum fitur ini) memakai token akun bila akun belum punya perangkat aktif.
     */
    public function isReplaced(Request $request, User $user): bool
    {
        $sessionToken = $this->sessionToken($request, $user);
        $activeToken = $this->activeToken($user);

        if ($sessionToken === null) {
            if ($activeToken === null) {
                $this->claim($request, $user);

                return false;
            }

            return true;
        }

        return $activeToken === null || ! hash_equals($activeToken, $sessionToken);
    }

    /**
     * Mengeluarkan perangkat lama, mencatat log audit LOGOUT, dan mengembalikan pesan popup.
     */
    public function logoutReplaced(Request $request, User $user): string
    {
        $this->logger->begin($request);
        $this->logger->record(AuditAction::Logout, 'Keluar otomatis: akun masuk di perangkat lain', user: $user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->flash(self::FLASH_KEY, true);

        return $this->message();
    }

    /**
     * Keluar biasa: lepaskan perangkat aktif bila sesi ini pemegangnya.
     */
    public function release(Request $request, User $user): void
    {
        $sessionToken = $this->sessionToken($request, $user);

        $activeToken = $this->activeToken($user);

        if ($sessionToken !== null && $activeToken !== null && hash_equals($activeToken, $sessionToken)) {
            $user->forceFill(['active_device_token' => null])->save();
        }
    }

    public function message(): string
    {
        return 'Akun Anda baru saja masuk di perangkat lain. SMART tidak dapat diakses di 2 perangkat sekaligus, sehingga perangkat ini dikeluarkan otomatis.';
    }

    private function sessionToken(Request $request, User $user): ?string
    {
        $token = $request->session()->get(self::SESSION_KEY.'.'.$user->getKey());

        return is_string($token) ? $token : null;
    }

    /**
     * Token perangkat aktif dibaca langsung dari database agar login di perangkat lain langsung terlihat.
     */
    private function activeToken(User $user): ?string
    {
        $token = User::whereKey($user->getKey())->value('active_device_token');

        return is_string($token) ? $token : null;
    }
}
