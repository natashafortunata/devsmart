<?php

namespace App\Providers;

use App\Models\MenuPermission;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\MenuCatalog;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Satu pencatat log audit per request, dipakai middleware dan trait RecordsAudit.
        $this->app->scoped(ActivityLogger::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Akses menu sesuai Master Peranan; Admin selalu memiliki semua akses.
        Gate::define('menu', fn (User $user, string $menu, string $level = MenuCatalog::VIEW): bool => MenuCatalog::rank(MenuPermission::accessFor($user->role, $menu, $user->roleDefinition?->code)) >= MenuCatalog::rank($level));
    }
}
