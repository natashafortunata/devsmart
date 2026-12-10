<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\RecordsAudit;
use App\Support\MenuCatalog;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Hak akses menu per peran: lihat atau ubah. Admin selalu memiliki semua akses.
 */
#[Fillable(['menu', 'role', 'access'])]
class MenuPermission extends Model
{
    use RecordsAudit;

    private const CACHE_KEY = 'menu_permissions';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /**
     * Akses peran terhadap menu: none, view, atau edit (sudah termasuk akses minimum transaksi).
     * Peran tambahan memakai kodenya sendiri ($roleCode) dengan akses minimum dari peran dasarnya ($role).
     */
    public static function accessFor(Role $role, string $menu, ?string $roleCode = null): string
    {
        if ($role === Role::Admin) {
            return MenuCatalog::EDIT;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => self::all()->mapWithKeys(fn (self $permission) => ["{$permission->menu}.{$permission->role}" => $permission->access])->all());
        $access = $stored["{$menu}.".($roleCode ?? $role->value)] ?? MenuCatalog::NONE;
        $required = MenuCatalog::requiredFor($role)[$menu] ?? MenuCatalog::NONE;

        return MenuCatalog::rank($required) > MenuCatalog::rank($access) ? $required : $access;
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
