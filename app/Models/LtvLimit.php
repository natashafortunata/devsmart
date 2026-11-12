<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Master LTV (Deviasi LTV).
 */
#[Fillable(['company_id', 'collateral_category_id', 'level', 'min_ltv', 'max_ltv'])]
class LtvLimit extends Model
{
    use RecordsAudit;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_ltv' => 'decimal:2',
            'max_ltv' => 'decimal:2',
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
     * @return BelongsTo<CollateralCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(CollateralCategory::class, 'collateral_category_id');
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
