<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Master Sewa (Deviasi Rate). Rate Kepala Cabang adalah rate normal (batas bawah, tanpa batas atas).
 */
#[Fillable(['company_id', 'product_id', 'level', 'min_rate', 'max_rate'])]
class RateLimit extends Model
{
    use RecordsAudit;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_rate' => 'decimal:2',
            'max_rate' => 'decimal:2',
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
