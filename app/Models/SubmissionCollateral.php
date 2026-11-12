<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu barang jaminan dalam pengajuan; satu SBG boleh berisi beberapa barang jaminan (Surat Edaran 031).
 * Taksiran barang = (karat / karat maksimal) x STLE x berat bersih.
 */
#[Fillable(['submission_id', 'collateral_category_id', 'description', 'karat', 'max_karat', 'net_weight', 'appraisal', 'sort_order'])]
class SubmissionCollateral extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'net_weight' => 'decimal:2',
            'appraisal' => 'decimal:2',
        ];
    }

    /**
     * Rumus taksiran emas dari formulir gadai.
     */
    public static function appraise(int|float $karat, int|float $maxKarat, int|float $stle, int|float $netWeight): float
    {
        return $maxKarat > 0 ? round($karat / $maxKarat * $stle * $netWeight, 2) : 0.0;
    }

    /**
     * Teks karat untuk dokumen, mis. "16/24".
     */
    public function karatLabel(): string
    {
        return $this->karat ? $this->karat.'/'.($this->max_karat ?: 24) : '-';
    }

    /**
     * @return BelongsTo<Submission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /**
     * @return BelongsTo<CollateralCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CollateralCategory::class, 'collateral_category_id');
    }
}
