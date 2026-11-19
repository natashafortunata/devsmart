<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu pinjaman aktif nasabah (dasar Deviasi One Obligor): tanggal pencairan, nomor SBG, dan nominal pinjaman.
 */
#[Fillable(['submission_id', 'disbursed_on', 'sbg_number', 'amount', 'sort_order'])]
class SubmissionActiveLoan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'disbursed_on' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Submission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
