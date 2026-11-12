<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu barang jaminan dalam pengajuan; satu SBG boleh berisi beberapa barang jaminan (Surat Edaran 031).
 */
#[Fillable(['submission_id', 'collateral_category_id', 'description', 'karat', 'appraisal', 'sort_order'])]
class SubmissionCollateral extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'appraisal' => 'decimal:2',
        ];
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
