<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['submission_id', 'sequence', 'role', 'assigned_user_id', 'assigned_title', 'sheet', 'is_wet_signature', 'status', 'decided_by', 'decided_at', 'note'])]
class ApprovalStep extends Model
{
    public const STATUS_WAITING = 'menunggu';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_RETURNED = 'dikembalikan';

    public const STATUS_MANUAL = 'manual';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'is_wet_signature' => 'boolean',
            'decided_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * Pejabat yang ditetapkan untuk langkah ini, mis. salah satu Direksi PT (Direktur Utama atau Direktur).
     * Kosong berarti langkah dapat diputuskan pejabat mana pun dengan peran tersebut.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * @return HasOne<Signature, $this>
     */
    public function signature(): HasOne
    {
        return $this->hasOne(Signature::class);
    }

    public function roleLabel(): string
    {
        if ($this->role === Role::DirekturPt) {
            $company = $this->submission->company;

            if (blank($this->assigned_title)) {
                return 'Direktur PT '.$company->code;
            }

            // Jabatan Direksi dicatat saat diajukan, mis. "Direktur Utama" menjadi "Direktur Utama PT GCDA".
            return self::mentionsCompany($this->assigned_title, $company) ? $this->assigned_title : $this->assigned_title.' PT '.$company->code;
        }

        return $this->role->label();
    }

    /**
     * Baris "Kepada" memo untuk Direksi PT, mis. "Direktur Utama PT. Gadai Cahaya Dana Abadi".
     */
    public function directorRecipientLine(): string
    {
        $company = $this->submission->company;
        $title = $this->assigned_title ?: 'Direktur';

        return self::mentionsCompany($title, $company) ? $title : $title.' '.$company->name;
    }

    /**
     * Nama pejabat untuk ditampilkan: yang memutuskan, atau pejabat yang ditetapkan bila belum diputuskan.
     */
    public function officialName(): ?string
    {
        return $this->decider?->name ?? $this->assignee?->name;
    }

    private static function mentionsCompany(string $title, Company $company): bool
    {
        $title = mb_strtolower($title);
        $name = mb_strtolower(trim(preg_replace('/^PT\.?\s*/i', '', $company->name)));

        return str_contains($title, mb_strtolower($company->code)) || ($name !== '' && str_contains($title, $name));
    }
}
