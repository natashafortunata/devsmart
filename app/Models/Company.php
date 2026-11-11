<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'erp_code', 'name', 'address', 'logo_path', 'logo_color', 'director_has_access', 'is_active'])]
class Company extends Model
{
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'director_has_access' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Area, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * @return HasMany<StleValue, $this>
     */
    public function stleValues(): HasMany
    {
        return $this->hasMany(StleValue::class);
    }

    public function currentStle(): ?float
    {
        $stle = $this->stleValues()->where('effective_from', '<=', now()->toDateString())->latest('effective_from')->first();

        return $stle ? (float) $stle->value : null;
    }
}
