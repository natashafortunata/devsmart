<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Master Pinjaman (Deviasi Limit Transaksi).
 */
#[Fillable(['company_id', 'product_id', 'level', 'min_amount', 'max_amount'])]
class LoanLimit extends Model
{
    use RecordsAudit;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_amount' => 'decimal:2',
            'max_amount' => 'decimal:2',
        ];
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

    /**
     * Jabatan (Master Jabatan) pada baris ini.
     *
     * @return BelongsTo<ApprovalPosition, $this>
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(ApprovalPosition::class, 'level', 'code');
    }
}
