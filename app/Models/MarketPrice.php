<?php

namespace App\Models;

use App\Enums\HpsType;
use Database\Factories\MarketPriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris Master HPS (Harga Pasar Setempat) Handphone atau Laptop. NAMA PT "ALL" berlaku untuk semua perusahaan.
 */
#[Fillable(['market_price_upload_id', 'type', 'company_scope', 'brand', 'model', 'series', 'ram', 'storage', 'storage_type', 'vga', 'year', 'price', 'is_active'])]
class MarketPrice extends Model
{
    /** @use HasFactory<MarketPriceFactory> */
    use HasFactory;

    public const ALL_COMPANIES = 'ALL';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => HpsType::class,
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Baris HPS yang berlaku untuk perusahaan: NAMA PT "ALL" atau kode perusahaan tersebut.
     */
    public function scopeForCompany(Builder $query, Company $company): void
    {
        $query->whereIn('company_scope', [self::ALL_COMPANIES, strtoupper($company->code)]);
    }

    /**
     * Nama barang, mis. "SAMSUNG GALAXY A54 5G SM-A546E".
     */
    public function itemName(): string
    {
        return trim(implode(' ', array_filter([$this->brand, $this->model, $this->series])));
    }

    /**
     * Spesifikasi, mis. "RAM 8 GB · 256 GB" atau "RAM 16 GB · 512 GB SSD · INTEL UHD · 2024".
     */
    public function specLabel(): string
    {
        $gb = fn (?string $value) => $value !== null && is_numeric($value) ? $value.' GB' : $value;

        return implode(' · ', array_filter([
            $this->ram !== null ? 'RAM '.$gb($this->ram) : null,
            trim(($gb($this->storage) ?? '').' '.($this->storage_type ?? '')) ?: null,
            $this->vga,
            $this->year,
        ]));
    }

    /**
     * Uraian barang jaminan yang disimpan pada pengajuan (menggantikan isian nama/uraian barang).
     */
    public function description(): string
    {
        return trim($this->itemName().($this->specLabel() !== '' ? ' ('.$this->specLabel().')' : ''));
    }

    /**
     * @return BelongsTo<MarketPriceUpload, $this>
     */
    public function upload(): BelongsTo
    {
        return $this->belongsTo(MarketPriceUpload::class, 'market_price_upload_id');
    }
}
