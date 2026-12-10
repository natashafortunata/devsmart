<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Batas waktu sesi idle: pengguna yang tidak beraktivitas selama durasi di Pengaturan Sistem dikeluarkan ke halaman login.
 *
 * Browser menghitung idle dari gerakan mouse, ketikan, sentuhan, dan gulir, lalu melapor ke server secara berkala
 * (heartbeat). Server memakai waktu aktivitas terakhir itu sebagai cadangan, mis. saat laptop tertidur lalu dibuka lagi.
 */
class IdleSession
{
    public const SESSION_KEY = 'idle.last_activity';

    /**
     * Jarak minimal antar-heartbeat dari browser selama pengguna aktif.
     */
    public const HEARTBEAT_SECONDS = 30;

    /**
     * Kelonggaran pemeriksaan server agar aktivitas di antara dua heartbeat tidak dianggap idle.
     */
    public const SERVER_GRACE_SECONDS = 60;

    /**
     * Kelonggaran saat browser sendiri yang melapor waktu idle habis (selisih jaringan dan pembulatan timer).
     */
    public const BROWSER_TOLERANCE_SECONDS = 15;

    public function __construct(private ActivityLogger $logger) {}

    public function timeoutSeconds(): int
    {
        return AppSetting::idleTimeoutMinutes() * 60;
    }

    /**
     * Lama idle (detik) pengguna ini menurut server, atau null bila belum tercatat di sesi ini.
     */
    public function idleSeconds(Request $request, User $user): ?int
    {
        $record = $request->session()->get(self::SESSION_KEY);

        if (! is_array($record) || ($record['user'] ?? null) !== $user->getKey()) {
            return null;
        }

        return max(now()->getTimestamp() - (int) $record['at'], 0);
    }

    /**
     * Pemeriksaan cadangan di setiap request: idle melewati batas (ditambah kelonggaran heartbeat), atau sesi
     * lama sudah habis dan pengguna masuk lagi otomatis lewat "Ingat saya".
     */
    public function hasExpired(Request $request, User $user): bool
    {
        $idle = $this->idleSeconds($request, $user);

        if ($idle === null) {
            return Auth::viaRemember();
        }

        return $idle > $this->timeoutSeconds() + self::SERVER_GRACE_SECONDS;
    }

    /**
     * Laporan browser bahwa waktu idle habis; dipercaya bila server juga mencatat idle hampir selama batas waktu.
     */
    public function browserReportIsValid(Request $request, User $user): bool
    {
        $idle = $this->idleSeconds($request, $user);

        return $idle === null || $idle >= $this->timeoutSeconds() - self::BROWSER_TOLERANCE_SECONDS;
    }

    public function touch(Request $request, User $user): void
    {
        $request->session()->put(self::SESSION_KEY, ['user' => $user->getKey(), 'at' => now()->getTimestamp()]);
    }

    /**
     * Mengeluarkan pengguna, mencatat log audit LOGOUT, dan mengembalikan pesan untuk halaman login.
     */
    public function logout(Request $request, User $user): string
    {
        $this->logger->begin($request);
        $this->logger->record(AuditAction::Logout, 'Keluar otomatis: tidak ada aktivitas selama '.$this->durationLabel(), user: $user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->message();
    }

    public function message(): string
    {
        return 'Sesi Anda berakhir karena tidak ada aktivitas selama '.$this->durationLabel().'. Silakan masuk kembali.';
    }

    public function durationLabel(): string
    {
        return AppSetting::idleTimeoutMinutes().' menit';
    }
}
