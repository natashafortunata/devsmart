<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengguna dengan kata sandi sementara (dibuat/direset Admin) wajib menggantinya sebelum memakai menu lain.
 */
class EnsurePasswordChanged
{
    /**
     * Route yang tetap boleh dibuka selama kata sandi sementara belum diganti.
     *
     * @var array<int, string>
     */
    private const ALLOWED_ROUTES = ['profile.edit', 'profile.password.edit', 'profile.password', 'logout', 'login', 'login.store', 'session.heartbeat', 'session.expired', 'session.device'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->must_change_password || in_array($request->route()?->getName(), self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403, 'Ganti kata sandi sementara terlebih dahulu.');

        return redirect()->route('profile.password.edit');
    }
}
