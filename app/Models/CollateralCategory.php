<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master Kategori Barang Jaminan. Batas LTV per kategori diatur di Master LTV.
 */
#[Fillable(['name', 'requires_karat', 'is_precious_metal', 'sort_order', 'is_active'])]
class CollateralCategory extends Model
{
    use RecordsAudit;

    /** Karatase tetap untuk kategori logam mulia (LM). */
    public const PRECIOUS_METAL_KARAT = 24;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_karat' => 'boolean',
            'is_precious_metal' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<LtvLimit, $this>
     */
    public function ltvLimits(): HasMany
    {
        return $this->hasMany(LtvLimit::class);
    }

    /**
     * @return HasMany<SubmissionCollateral, $this>
     */
    public function submissionCollaterals(): HasMany
    {
        return $this->hasMany(SubmissionCollateral::class);
    }
}
