<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu barang jaminan dalam pengajuan; satu SBG boleh berisi beberapa barang jaminan (Surat Edaran 031).
 * Taksiran barang = (karat / karat maksimal) x STLE x berat bersih.
 * Barang kategori HPS (Handphone/Laptop): taksiran = harga HPS saat pengajuan x jumlah.
 */
#[Fillable(['submission_id', 'collateral_category_id', 'market_price_id', 'unit_price', 'description', 'quantity', 'unit', 'karat', 'max_karat', 'gross_weight', 'net_weight', 'appraisal', 'sort_order'])]
class SubmissionCollateral extends Model
{
    /**
     * Pilihan satuan barang di formulir (tetap dapat diketik bebas).
     *
     * @var array<int, string>
     */
    public const UNITS = ['pcs', 'set', 'pasang', 'keping', 'buah'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'gross_weight' => 'decimal:2',
            'net_weight' => 'decimal:2',
            'appraisal' => 'decimal:2',
            'unit_price' => 'decimal:2',
        ];
    }

    /**
     * Jumlah dan satuan, mis. "12 pcs".
     */
    public function quantityLabel(): string
    {
        return ($this->quantity ?: 1).' '.($this->unit ?: 'pcs');
    }

    /**
     * Berat kotor / berat bersih untuk dokumen, mis. "8,51 / 8,21 gr".
     */
    public function weightLabel(): string
    {
        if ($this->gross_weight === null && $this->net_weight === null) {
            return '-';
        }

        $format = fn ($value) => $value !== null ? number_format((float) $value, 2, ',', '.') : '-';

        return $format($this->gross_weight).' / '.$format($this->net_weight).' gr';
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
     * @return BelongsTo<MarketPrice, $this>
     */
    public function marketPrice(): BelongsTo
    {
        return $this->belongsTo(MarketPrice::class);
    }

    /**
     * @return BelongsTo<CollateralCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CollateralCategory::class, 'collateral_category_id');
    }
}
