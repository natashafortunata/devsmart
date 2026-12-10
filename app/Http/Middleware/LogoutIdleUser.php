<?php

namespace App\Http\Middleware;

use App\Services\IdleSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengeluarkan pengguna yang idle melewati batas waktu di Pengaturan Sistem dan mencatat aktivitas terakhirnya.
 */
class LogoutIdleUser
{
    /**
     * Laporan "waktu idle habis" dari browser diperiksa sendiri oleh SessionController tanpa memperbarui aktivitas;
     * pemeriksaan perangkat berkala juga tidak dihitung sebagai aktivitas.
     *
     * @var array<int, string>
     */
    private const SKIPPED_ROUTES = ['session.expired', 'session.device'];

    public function __construct(private IdleSession $idleSession) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $request->hasSession() || in_array($request->route()?->getName(), self::SKIPPED_ROUTES, true)) {
            return $next($request);
        }

        if ($this->idleSession->hasExpired($request, $user)) {
            $message = $this->idleSession->logout($request, $user);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['message' => $message, 'redirect' => route('login')], 401);
            }

            return redirect()->route('login')->with('status', $message);
        }

        $this->idleSession->touch($request, $user);

        return $next($request);
    }
}
