<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Daftar peran di Master Peranan.
 *
 * Peran bawaan (is_system) berasal dari App\Enums\Role dan hanya dapat diganti namanya. Peran tambahan
 * dibuat Admin dan mengikuti satu peran dasar: transaksi (membuat, mengajukan, menyetujui) dan cakupan data
 * sama dengan peran dasarnya, sedangkan nama dan hak akses menunya berdiri sendiri.
 */
#[Fillable(['code', 'name', 'base_role', 'is_system'])]
class RoleDefinition extends Model
{
    use RecordsAudit;

    private const CACHE_KEY = 'role_definition_names';

    public const CUSTOM_CODE_PREFIX = 'peran_';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_role' => Role::class,
            'is_system' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::forgetCache());
        static::deleted(fn () => self::forgetCache());
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Peran bawaan dahulu (sesuai urutan bawaan), lalu peran tambahan menurut nama.
     *
     * @param  Builder<RoleDefinition>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByDesc('is_system')->orderBy('id');
    }

    /**
     * Peran yang hak akses menunya diatur di tabel (semua kecuali Admin, yang selalu memiliki semua akses).
     *
     * @return Collection<int, RoleDefinition>
     */
    public static function configurable(): Collection
    {
        return self::query()->where('code', '!=', Role::Admin->value)->ordered()->get();
    }

    /**
     * Pilihan peran pada formulir pengguna: kode peran → nama (peran tambahan menyebut peran dasarnya).
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return self::query()->ordered()->get()
            ->mapWithKeys(fn (self $definition) => [$definition->code => $definition->optionLabel()])
            ->all();
    }

    public function optionLabel(): string
    {
        return $this->is_system ? $this->name : $this->name.' (mengikuti '.$this->base_role->label().')';
    }

    /**
     * Nama tampilan peran bawaan yang sudah diubah Admin, atau null bila belum ada.
     */
    public static function nameFor(Role $role): ?string
    {
        return self::systemNames()[$role->value] ?? null;
    }

    /**
     * @return array<string, string>
     */
    private static function systemNames(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => self::query()->where('is_system', true)->pluck('name', 'code')->all());
        } catch (Throwable) {
            // Tabel belum tersedia (mis. saat migrasi berjalan): pakai nama bawaan.
            return [];
        }
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        MenuPermission::forgetCache();
    }
}
