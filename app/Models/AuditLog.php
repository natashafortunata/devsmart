<?php

namespace App\Models;

use App\Enums\AuditAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'username', 'description', 'subject_type', 'subject_id', 'action', 'old_values', 'new_values', 'method', 'url', 'ip_address', 'admin_only'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Nama data yang mudah dibaca untuk setiap model yang dicatat.
     *
     * @var array<string, string>
     */
    public const SUBJECT_LABELS = [
        'AdminFee' => 'Master Biaya Administrasi',
        'AppSetting' => 'Pengaturan Sistem',
        'ApprovalPosition' => 'Jabatan wewenang',
        'Area' => 'Area',
        'Branch' => 'Cabang',
        'CollateralCategory' => 'Kategori Barang Jaminan',
        'Company' => 'Perusahaan',
        'Delegation' => 'Delegasi',
        'LoanLimit' => 'Master Pinjaman',
        'LtvLimit' => 'Master LTV',
        'MenuPermission' => 'Hak akses menu',
        'RoleDefinition' => 'Peran',
        'Product' => 'Produk Gadai',
        'RateLimit' => 'Master Sewa',
        'StleValue' => 'Master STLE',
        'Submission' => 'Pengajuan',
        'User' => 'Pengguna',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'old_values' => 'array',
            'new_values' => 'array',
            'admin_only' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subjectLabel(): ?string
    {
        if ($this->subject_type === null) {
            return null;
        }

        return (self::SUBJECT_LABELS[$this->subject_type] ?? $this->subject_type).($this->subject_id ? ' #'.$this->subject_id : '');
    }

    /**
     * Nilai lama/baru sebagai baris "kolom: nilai".
     *
     * @param  array<string, mixed>|null  $values
     * @return array<int, string>
     */
    public static function valueLines(?array $values): array
    {
        return collect($values ?? [])
            ->except(['created_at', 'updated_at'])
            ->map(fn (mixed $value, string|int $key): string => $key.': '.(is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (is_bool($value) ? ($value ? 'ya' : 'tidak') : ($value ?? '-'))))
            ->values()
            ->all();
    }
}
