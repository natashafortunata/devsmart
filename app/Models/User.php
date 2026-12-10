<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\RecordsAudit;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'username', 'password', 'must_change_password', 'password_changed_at', 'role', 'role_definition_id', 'position', 'secondary_role', 'secondary_position', 'company_id', 'area_id', 'branch_id', 'is_alternate', 'signing_order', 'is_active', 'failed_attempts', 'locked_at'])]
#[Hidden(['password', 'remember_token', 'active_device_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, RecordsAudit;

    public const MAX_FAILED_ATTEMPTS = 3;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'role' => Role::class,
            'secondary_role' => Role::class,
            'is_alternate' => 'boolean',
            'signing_order' => 'integer',
            'is_active' => 'boolean',
            'locked_at' => 'datetime',
        ];
    }

    /**
     * Peran tambahan dari Master Peranan (null untuk peran bawaan). Kolom "role" tetap berisi peran dasarnya.
     *
     * @return BelongsTo<RoleDefinition, $this>
     */
    public function roleDefinition(): BelongsTo
    {
        return $this->belongsTo(RoleDefinition::class);
    }

    /**
     * Kode peran untuk formulir dan hak akses menu: kode peran tambahan, atau nilai peran bawaan.
     */
    public function roleCode(): string
    {
        return $this->roleDefinition?->code ?? $this->role->value;
    }

    /**
     * Nama peran yang tampil: nama peran tambahan, atau nama peran bawaan (dapat diubah Admin).
     */
    public function roleLabel(): string
    {
        return $this->roleDefinition?->name ?? $this->role->label();
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Pesan salah kata sandi berjumlah, mis. "Salah kata sandi 1/3 kali, akun akan terkunci."
     */
    public static function failedAttemptMessage(int $attempts): string
    {
        return 'Salah kata sandi '.$attempts.'/'.self::MAX_FAILED_ATTEMPTS.' kali, akun akan terkunci.';
    }

    public static function lockedMessage(): string
    {
        return 'Salah kata sandi '.self::MAX_FAILED_ATTEMPTS.'/'.self::MAX_FAILED_ATTEMPTS.' kali. Akun dikunci; hubungi Admin untuk mengaktifkan kembali.';
    }

    public function hasStoredSignature(): bool
    {
        return filled($this->signature_path);
    }

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function hasRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * Cabang tempat user bertindak sebagai Kepala Cabang: cabangnya sendiri (Kepala Cabang)
     * atau cabang Kepala Cabang yang mendelegasikan kepadanya pada periode aktif.
     *
     * @return Collection<int, int>
     */
    public function kepalaCabangBranchIds(): Collection
    {
        $own = $this->role === Role::KepalaCabang && $this->branch_id !== null ? [$this->branch_id] : [];

        $delegated = Delegation::active()
            ->where('to_user_id', $this->id)
            ->whereHas('fromUser', fn (Builder $query) => $query->where('role', Role::KepalaCabang)->where('is_active', true))
            ->with('fromUser:id,branch_id')
            ->get()
            ->pluck('fromUser.branch_id');

        return collect($own)->merge($delegated)->filter()->unique()->values();
    }

    /**
     * Cabang tempat user boleh membuat dan mengubah draf pengajuan.
     *
     * @return Collection<int, int>
     */
    public function draftingBranchIds(): Collection
    {
        $own = $this->role->isBranchUser() && $this->branch_id !== null ? [$this->branch_id] : [];

        return collect($own)->merge($this->kepalaCabangBranchIds())->unique()->values();
    }

    public function canCreateSubmissions(): bool
    {
        return $this->draftingBranchIds()->isNotEmpty();
    }

    public function canEditSubmission(Submission $submission): bool
    {
        return $submission->status->isEditable()
            && ($this->draftingBranchIds()->contains($submission->branch_id) || $submission->created_by === $this->id);
    }

    /**
     * Menandatangani dan mengajukan: Kepala Cabang atau penerima delegasinya.
     */
    public function canSubmitSubmission(Submission $submission): bool
    {
        return $submission->status->isEditable() && $this->kepalaCabangBranchIds()->contains($submission->branch_id);
    }

    /**
     * Apakah cakupan user ini meliputi cabang tersebut (syarat penerima delegasi Kepala Cabang).
     */
    public function coversBranch(Branch $branch): bool
    {
        return match ($this->role) {
            Role::AreaManager => $this->area_id === $branch->area_id,
            Role::AreaOperationManager => $this->area_id !== null ? $this->area_id === $branch->area_id : $this->company_id === $branch->company_id,
            default => $this->branch_id === $branch->id,
        };
    }

    public function positionLabel(): string
    {
        return $this->position ?: $this->roleLabel();
    }

    /**
     * Label jabatan tambahan, mis. "GM Operasional".
     */
    public function secondaryPositionLabel(): ?string
    {
        return $this->secondary_role ? ($this->secondary_position ?: $this->secondary_role->label()) : null;
    }

    /**
     * Semua jabatan untuk daftar pilihan, mis. "Direktur GCDA / GM Operasional".
     */
    public function positionsLabel(): string
    {
        return collect([$this->positionLabel(), $this->secondaryPositionLabel()])->filter()->implode(' / ');
    }

    /**
     * Jabatan yang tampil di tanda tangan sesuai langkah yang disetujui: jabatan tambahan bila langkah itu
     * milik peran tambahannya (mis. langkah GM ditandatangani sebagai "GM Operasional").
     */
    public function positionFor(?Role $stepRole): string
    {
        if ($stepRole !== null && $this->secondary_role === $stepRole && $this->role !== $stepRole) {
            return $this->secondaryPositionLabel();
        }

        return $this->positionLabel();
    }

    public function isApproverInAnyPosition(): bool
    {
        return $this->role->isApprover() || (bool) $this->secondary_role?->isApprover();
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    }
}
