<?php

namespace App\Models;

use App\Enums\HpsType;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master Kategori Barang Jaminan. Batas LTV per kategori diatur di Master LTV.
 */
#[Fillable(['name', 'requires_karat', 'is_precious_metal', 'karat_from', 'karat_to', 'hps_type', 'sort_order', 'is_active'])]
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
            'karat_from' => 'integer',
            'karat_to' => 'integer',
            'hps_type' => HpsType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Kategori elektronik (Handphone/Laptop) ditaksir dari Master HPS, tanpa uraian, karatase, dan berat.
     */
    public function usesHps(): bool
    {
        return $this->hps_type !== null;
    }

    /**
     * Rentang karatase yang boleh diinput untuk kategori ini: logam mulia selalu 24; selain itu batas kategori, bawaan 1 sampai karat maksimal.
     *
     * @return array{0: int, 1: int}
     */
    public function karatRange(): array
    {
        $maxKarat = (int) config('smart.max_karat');

        if ($this->is_precious_metal) {
            return [self::PRECIOUS_METAL_KARAT, self::PRECIOUS_METAL_KARAT];
        }

        return [$this->karat_from ?: 1, min($this->karat_to ?: $maxKarat, $maxKarat)];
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
