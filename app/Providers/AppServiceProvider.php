<?php

namespace App\Providers;

use App\Models\MenuPermission;
use App\Models\User;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Akses menu sesuai Master Peranan; Admin selalu memiliki semua akses.
        Gate::define('menu', fn (User $user, string $menu, string $level = MenuCatalog::VIEW): bool => MenuCatalog::rank(MenuPermission::accessFor($user->role, $menu)) >= MenuCatalog::rank($level));
    }
}
