<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Master Biaya Administrasi: biaya administrasi per golongan uang pinjaman, per perusahaan dan produk gadai.
 */
#[Fillable(['company_id', 'product_id', 'min_amount', 'max_amount', 'fee'])]
class AdminFee extends Model
{
    use RecordsAudit;

    /**
     * Tiering SE 018/PT. GHA-DIR/IV/2026 (berlaku 20 April 2026) untuk Gadai Emas Reguler:
     * [uang pinjaman dari, sampai (null = tanpa batas), biaya administrasi].
     *
     * @var array<int, array{0: int, 1: int|null, 2: int}>
     */
    public const SE_018_TIERS = [
        [0, 500_000, 0],
        [500_001, 1_000_000, 10_000],
        [1_000_001, 2_500_000, 25_000],
        [2_500_001, 5_000_000, 40_000],
        [5_000_001, 10_000_000, 50_000],
        [10_000_001, 15_000_000, 85_000],
        [15_000_001, 20_000_000, 100_000],
        [20_000_001, 25_000_000, 125_000],
        [25_000_001, 50_000_000, 150_000],
        [50_000_001, 75_000_000, 200_000],
        [75_000_001, 100_000_000, 225_000],
        [100_000_001, null, 250_000],
    ];

    /**
     * Kode produk yang diatur SE 018 (Gadai Emas Reguler).
     */
    public const SE_018_PRODUCT_CODE = 'REG';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
            'fee' => 'decimal:2',
        ];
    }

    /**
     * Biaya administrasi normal untuk nilai pinjaman ini, atau null bila belum diatur.
     */
    public static function normalFor(int $companyId, int $productId, float $amount): ?float
    {
        $tier = self::query()
            ->where('company_id', $companyId)
            ->where('product_id', $productId)
            ->where('min_amount', '<=', $amount)
            ->where(fn ($query) => $query->whereNull('max_amount')->orWhere('max_amount', '>=', $amount))
            ->orderByDesc('min_amount')
            ->first();

        return $tier ? (float) $tier->fee : null;
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
