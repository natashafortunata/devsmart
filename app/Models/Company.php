<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['code', 'erp_code', 'name', 'address', 'logo_path', 'logo_color', 'director_has_access', 'is_active'])]
class Company extends Model
{
    use HasFactory, RecordsAudit;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'director_has_access' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Urutan baku perusahaan: kode ERP menaik (A01, A02, ..., C01); perusahaan tanpa kode ERP di akhir.
     *
     * @param  Builder<Company>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderByRaw('erp_code is null')->orderBy('erp_code')->orderBy('code');
    }

    /**
     * @return HasMany<Area, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Akun Direktur PT (termasuk pejabat alternatif) milik perusahaan ini.
     *
     * @return HasMany<User, $this>
     */
    public function directors(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::DirekturPt);
    }

    /**
     * Direksi PT penandatangan: Direktur PT aktif yang bukan pejabat alternatif, urut sesuai urutan tanda tangan.
     * Masing-masing menandatangani pengajuan perusahaan ini yang sampai level Direktur Utama.
     *
     * @return HasMany<User, $this>
     */
    public function signingDirectors(): HasMany
    {
        return $this->directors()
            ->where('is_active', true)
            ->where('is_alternate', false)
            ->orderByRaw('signing_order is null')
            ->orderBy('signing_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<StleValue, $this>
     */
    public function stleValues(): HasMany
    {
        return $this->hasMany(StleValue::class);
    }

    /**
     * URL logo mengikuti alamat yang sedang dibuka pengguna (mis. 10.0.2.2 di emulator, IP laptop di ponsel),
     * bukan APP_URL, agar logo tetap tampil saat SMART diakses dari perangkat lain.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset('storage/'.ltrim($this->logo_path, '/')) : null;
    }

    /**
     * Logo sebagai data URI untuk PDF (dompdf tidak memuat URL lokal).
     */
    public function logoDataUri(): ?string
    {
        $disk = Storage::disk('public');

        if (! $this->logo_path || ! $disk->exists($this->logo_path)) {
            return null;
        }

        return 'data:'.$disk->mimeType($this->logo_path).';base64,'.base64_encode($disk->get($this->logo_path));
    }

    public function currentStle(): ?float
    {
        $stle = $this->stleValues()->where('effective_from', '<=', now()->toDateString())->latest('effective_from')->first();

        return $stle ? (float) $stle->value : null;
    }
}
