<?php

namespace App\Models;

use App\Enums\DeviationType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'number', 'company_id', 'branch_id', 'created_by', 'submitted_by', 'status', 'current_sequence',
    'deviation_types', 'transaction_type', 'product_id',
    'customer_name', 'customer_address', 'disbursement', 'total_outstanding',
    'appraisal', 'stle', 'loan_limit_normal', 'ltv_normal', 'ltv_requested', 'rate_normal', 'rate_requested', 'admin_fee_normal', 'admin_fee_requested',
    'existing_facility', 'reasons', 'route_level', 'requires_wet_signature', 'wet_signature_path',
    'wet_signature_uploaded_by', 'wet_signature_uploaded_at', 'sbg_number', 'sbg_updated_by', 'sbg_updated_at',
    'submitted_at', 'finished_at', 'archive_reminded_at', 'final_pdf_path',
])]
class Submission extends Model
{
    use HasFactory, RecordsAudit;

    public const TRANSACTION_TYPES = [
        'gadai_baru' => 'Gadai baru',
        'perpanjangan' => 'Perpanjangan',
    ];

    /**
     * Field fasilitas eksisting untuk transaksi perpanjangan (bagian 4.4a dokumen analisis).
     *
     * @var array<string, string>
     */
    public const EXISTING_FACILITY_FIELDS = [
        'customer_since' => 'Nasabah sejak',
        'noa_count' => 'Jumlah NoA eksisting',
        'total_existing_loan' => 'Total pinjaman eksisting',
        'old_sbg' => 'No. SBG lama',
        'up_existing' => 'UP eksisting',
        'stle_old' => 'STLE lama',
        'ltv_old' => 'LTV lama',
        'rate_old' => 'Rate lama',
        'renewal_cost' => 'Total biaya perpanjangan',
        'up_max_normal' => 'UP maksimal sesuai LTV normal',
        'principal_reduction' => 'Kewajiban pengurangan pokok',
        'installment_period' => 'Jangka waktu cicilan pengurangan pokok',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'deviation_types' => 'array',
            'existing_facility' => 'array',
            'reasons' => 'array',
            'requires_wet_signature' => 'boolean',
            'disbursement' => 'decimal:2',
            'total_outstanding' => 'decimal:2',
            'appraisal' => 'decimal:2',
            'stle' => 'decimal:2',
            'loan_limit_normal' => 'decimal:2',
            'ltv_normal' => 'decimal:2',
            'ltv_requested' => 'decimal:2',
            'rate_normal' => 'decimal:2',
            'rate_requested' => 'decimal:2',
            'admin_fee_normal' => 'decimal:2',
            'admin_fee_requested' => 'decimal:2',
            'wet_signature_uploaded_at' => 'datetime',
            'sbg_updated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'finished_at' => 'datetime',
            'archive_reminded_at' => 'datetime',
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
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Barang jaminan dalam pengajuan (bisa lebih dari satu).
     *
     * @return HasMany<SubmissionCollateral, $this>
     */
    public function collaterals(): HasMany
    {
        return $this->hasMany(SubmissionCollateral::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Pinjaman aktif nasabah yang dirinci untuk Deviasi One Obligor.
     *
     * @return HasMany<SubmissionActiveLoan, $this>
     */
    public function activeLoans(): HasMany
    {
        return $this->hasMany(SubmissionActiveLoan::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Total pinjaman aktif nasabah, atau null bila tidak dirinci.
     *
     * @param  bool  $fresh  Baca ulang dari database walaupun relasi sudah dimuat.
     */
    public function activeLoansTotal(bool $fresh = false): ?float
    {
        $loans = $this->relationLoaded('activeLoans') && ! $fresh ? $this->activeLoans : $this->activeLoans()->get();

        return $loans->isEmpty() ? null : (float) $loans->sum(fn (SubmissionActiveLoan $loan) => (float) $loan->amount);
    }

    /**
     * LTV dasar Maksimal Pembiayaan: LTV yang diajukan (Deviasi LTV), selain itu default LTV.
     *
     * @param  float|null  $defaultLtv  Default LTV dari master bila pengajuan belum menyimpan ltv_normal (draf).
     */
    public function financingLtv(?float $defaultLtv = null): ?float
    {
        if ($this->ltv_requested !== null) {
            return (float) $this->ltv_requested;
        }

        return $this->ltv_normal !== null ? (float) $this->ltv_normal : $defaultLtv;
    }

    /**
     * Pengajuan gadai elektronik: seluruh barang jaminannya ditaksir dari HPS (harga HPS × jumlah), bukan dari STLE.
     */
    public function usesHps(): bool
    {
        return $this->collaterals->isNotEmpty() && $this->collaterals->every(fn (SubmissionCollateral $item) => $item->unit_price !== null);
    }

    /**
     * Maksimal Pembiayaan = total taksiran × LTV (LTV yang diajukan, atau default LTV bila tidak mengajukan Deviasi LTV).
     */
    public function maxFinancing(?float $defaultLtv = null): ?float
    {
        $ltv = $this->financingLtv($defaultLtv);

        if ($this->appraisal === null || $ltv === null) {
            return null;
        }

        return round((float) $this->appraisal * $ltv / 100, 2);
    }

    /**
     * Baris "Kepada" memo sesuai urutan rute, mis. "Direktur PT. Gadai Cahaya Dana Abadi" untuk Direktur PT
     * dan "Direktur Utama PT. Gemilang Hartadinata Abadi" untuk pejabat Holding.
     *
     * @param  int|null  $sheet  Batasi ke pejabat pada lembar tertentu (memo lembar 1 hanya berisi Area Manager dan Direktur PT).
     * @return array<int, string>
     */
    public function recipientLines(?int $sheet = null): array
    {
        $holding = config('smart.holding_name');

        return $this->steps
            ->when($sheet !== null, fn ($steps) => $steps->where('sheet', $sheet))
            ->sortBy([['sequence', 'asc'], ['id', 'asc']])
            ->map(fn (ApprovalStep $step) => match ($step->role) {
                // Setiap Direksi PT penandatangan ditulis dengan jabatannya, mis. Direktur Utama dan Direktur.
                Role::DirekturPt => $step->setRelation('submission', $this)->directorRecipientLine(),
                Role::DirekturUtama, Role::DirekturKeuangan => $step->role->label().' '.$holding,
                default => $step->role->label(),
            })
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Ringkasan barang jaminan untuk daftar dan notifikasi, mis. "2 barang: kalung 21K; cincin 18K".
     */
    public function collateralSummary(): string
    {
        $items = $this->collaterals;

        return $items->count() === 1
            ? $items->first()->description
            : $items->count().' barang: '.$items->pluck('description')->implode('; ');
    }

    /**
     * Jabatan tertinggi yang menentukan rute approval.
     *
     * @return BelongsTo<ApprovalPosition, $this>
     */
    public function routePosition(): BelongsTo
    {
        return $this->belongsTo(ApprovalPosition::class, 'route_level', 'code');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sbgUpdater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sbg_updated_by');
    }

    /**
     * @return HasMany<SubmissionAttachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(SubmissionAttachment::class);
    }

    /**
     * @return HasMany<ApprovalStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(ApprovalStep::class)->orderBy('sequence')->orderBy('id');
    }

    /**
     * @return HasMany<Signature, $this>
     */
    public function signatures(): HasMany
    {
        return $this->hasMany(Signature::class);
    }

    /**
     * @return HasMany<SubmissionLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(SubmissionLog::class)->latest('created_at')->latest('id');
    }

    /**
     * @return HasMany<ArchiveDownload, $this>
     */
    public function downloads(): HasMany
    {
        return $this->hasMany(ArchiveDownload::class);
    }

    /**
     * @return Collection<int, DeviationType>
     */
    public function deviationTypeEnums(): Collection
    {
        return collect($this->deviation_types ?? [])->map(fn (string $type) => DeviationType::from($type));
    }

    public function perihal(): string
    {
        $deviations = $this->deviationTypeEnums()->map(fn (DeviationType $type) => $type->label())->implode(', ');

        return ($deviations ?: 'Pengajuan deviasi').' - '.(self::TRANSACTION_TYPES[$this->transaction_type] ?? $this->transaction_type);
    }

    public function isPerpanjangan(): bool
    {
        return $this->transaction_type === 'perpanjangan';
    }

    public function needsSbg(): bool
    {
        return $this->status === SubmissionStatus::Disetujui && blank($this->sbg_number);
    }

    /**
     * Nomor SBG diisi Teller, Penaksir, atau Kepala Cabang dari cabang pengaju setelah pengajuan disetujui.
     */
    public function sbgEditableBy(User $user): bool
    {
        return $this->status === SubmissionStatus::Disetujui && $user->role->isBranchUser() && $user->branch_id === $this->branch_id;
    }

    public function needsWetSignatureUpload(): bool
    {
        return $this->status === SubmissionStatus::Disetujui && $this->requires_wet_signature && blank($this->wet_signature_path);
    }

    /**
     * Membatasi data sesuai hak akses: user cabang hanya cabangnya, Area Manager areanya, Direktur PT perusahaannya.
     *
     * @param  Builder<Submission>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match (true) {
            // Jabatan tambahan tingkat Holding (mis. GM Operasional) membuka seluruh cabang agar pengajuan delegasinya dapat dibuka.
            $user->role->seesAllBranches(), (bool) $user->secondary_role?->seesAllBranches() => null,
            $user->role->isBranchUser() => $query->where('branch_id', $user->branch_id),
            $user->role->isAreaLevel() && $user->area_id !== null => $query->whereHas('branch', fn (Builder $branch) => $branch->where('area_id', $user->area_id)),
            $user->role === Role::AreaOperationManager => $query->where('company_id', $user->company_id),
            $user->role === Role::DirekturPt => $query->where('company_id', $user->company_id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
