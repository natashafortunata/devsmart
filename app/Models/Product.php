<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Master Produk Gadai. Batas pinjaman dan rate per produk diatur di Master Pinjaman dan Master Sewa.
 */
#[Fillable(['code', 'name', 'is_active'])]
class Product extends Model
{
    use RecordsAudit;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<LoanLimit, $this>
     */
    public function loanLimits(): HasMany
    {
        return $this->hasMany(LoanLimit::class);
    }

    /**
     * @return HasMany<RateLimit, $this>
     */
    public function rateLimits(): HasMany
    {
        return $this->hasMany(RateLimit::class);
    }

    /**
     * @return HasMany<Submission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}
