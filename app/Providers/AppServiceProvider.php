<?php

namespace App\Providers;

use App\Models\MasterPermission;
use App\Models\User;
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
        // Admin selalu boleh mengubah master deviasi; peran lain sesuai pengaturan Master Peranan.
        Gate::define('manage-master', fn (User $user, string $master): bool => $user->isAdmin()
            || MasterPermission::where('master', $master)->where('role', $user->role->value)->exists());

        Gate::define('manage-stle', fn (User $user): bool => Gate::forUser($user)->allows('manage-master', 'stle'));
    }
}
