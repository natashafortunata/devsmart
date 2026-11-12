<?php

namespace App\Http\Middleware;

use App\Support\MenuCatalog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memeriksa akses menu sesuai Master Peranan, mis. "menu:perusahaan,edit".
 * Nama menu yang diawali ":" diambil dari parameter route, mis. "menu::type,view".
 */
class EnsureMenuAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $menu, string $level = MenuCatalog::VIEW): Response
    {
        if (str_starts_with($menu, ':')) {
            $menu = (string) $request->route(substr($menu, 1));
        }

        abort_unless(
            $request->user() && Gate::forUser($request->user())->allows('menu', [$menu, $level]),
            403,
            $level === MenuCatalog::EDIT ? 'Anda hanya memiliki akses lihat untuk menu ini.' : 'Anda tidak memiliki akses ke menu ini.',
        );

        return $next($request);
    }
}
