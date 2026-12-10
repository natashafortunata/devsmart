<?php

namespace App\Http\Controllers;

use App\Services\IdleSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Batas waktu sesi idle dari sisi browser: heartbeat selama pengguna aktif dan laporan saat waktu idle habis.
 */
class SessionController extends Controller
{
    public function __construct(private IdleSession $idleSession) {}

    /**
     * Pengguna masih aktif di halaman (mengetik, menggulir, dll.) tanpa berpindah halaman.
     * Waktu aktivitas terakhir sudah diperbarui middleware LogoutIdleUser.
     */
    public function heartbeat(): JsonResponse
    {
        return response()->json(['timeout_seconds' => $this->idleSession->timeoutSeconds()]);
    }

    /**
     * Pemeriksaan berkala dari browser: sampai di sini berarti perangkat ini masih perangkat aktif akun.
     * Bila akun sudah masuk di perangkat lain, middleware EnsureSingleDevice lebih dulu menjawab 401.
     */
    public function device(): JsonResponse
    {
        return response()->json(['active' => true]);
    }

    /**
     * Browser melaporkan waktu idle habis: keluarkan pengguna ke halaman login dengan pesan.
     * Bila server mencatat pengguna masih aktif (mis. di tab lain), pengguna tetap masuk.
     */
    public function expired(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login')->with('status', $this->idleSession->message());
        }

        if (! $this->idleSession->browserReportIsValid($request, $user)) {
            return redirect()->to(url()->previous(route('dashboard')));
        }

        return redirect()->route('login')->with('status', $this->idleSession->logout($request, $user));
    }
}
