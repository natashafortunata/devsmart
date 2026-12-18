<?php

namespace App\Models;

use App\Enums\HpsType;
use Database\Factories\MarketPriceUploadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu kali upload Master HPS. Hanya upload terakhir per jenis (Handphone/Laptop) yang aktif.
 */
#[Fillable(['type', 'file_name', 'row_count', 'uploaded_by', 'is_active'])]
class MarketPriceUpload extends Model
{
    /** @use HasFactory<MarketPriceUploadFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => HpsType::class,
            'row_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<MarketPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(MarketPrice::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
