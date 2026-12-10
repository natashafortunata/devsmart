<?php

namespace App\Http\Middleware;

use App\Services\SingleDeviceSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengeluarkan perangkat lama bila akun yang sama sudah masuk di perangkat lain (desktop atau ponsel).
 */
class EnsureSingleDevice
{
    public function __construct(private SingleDeviceSession $devices) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $request->hasSession() || ! $this->devices->isReplaced($request, $user)) {
            return $next($request);
        }

        $message = $this->devices->logoutReplaced($request, $user);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['message' => $message, 'reason' => 'other_device', 'redirect' => route('login')], 401);
        }

        return redirect()->route('login');
    }
}
