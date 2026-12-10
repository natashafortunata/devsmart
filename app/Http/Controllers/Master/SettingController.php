<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\IdleSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan Sistem (khusus Admin), mis. batas waktu sesi idle.
 */
class SettingController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Master/Settings', [
            'idleTimeoutMinutes' => AppSetting::idleTimeoutMinutes(),
            'minIdleTimeoutMinutes' => AppSetting::MIN_IDLE_TIMEOUT_MINUTES,
            'maxIdleTimeoutMinutes' => AppSetting::maxIdleTimeoutMinutes(),
            'defaultIdleTimeoutMinutes' => AppSetting::DEFAULT_IDLE_TIMEOUT_MINUTES,
            'graceSeconds' => IdleSession::SERVER_GRACE_SECONDS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'idle_timeout_minutes' => ['required', 'integer', 'min:'.AppSetting::MIN_IDLE_TIMEOUT_MINUTES, 'max:'.AppSetting::maxIdleTimeoutMinutes()],
        ], [], ['idle_timeout_minutes' => 'batas waktu idle']);

        AppSetting::put(AppSetting::IDLE_TIMEOUT_MINUTES, (string) $validated['idle_timeout_minutes']);

        return back()->with('success', 'Batas waktu idle diubah menjadi '.$validated['idle_timeout_minutes'].' menit. Berlaku untuk semua pengguna mulai halaman berikutnya yang dibuka.');
    }
}
