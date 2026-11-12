<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Master Jabatan: level wewenang yang dipilih pada Master Pinjaman, Sewa, dan LTV.
 * Urutan 0 adalah batas normal (wewenang Kepala Cabang); "roles" adalah peran yang menyetujui pada level ini.
 */
#[Fillable(['code', 'name', 'rank', 'roles', 'is_active'])]
class ApprovalPosition extends Model
{
    use RecordsAudit;

    public const NORMAL_RANK = 0;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'roles' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function isNormal(): bool
    {
        return $this->rank === self::NORMAL_RANK;
    }

    /**
     * @return Collection<int, Role>
     */
    public function roleEnums(): Collection
    {
        return collect($this->roles ?? [])->map(fn (string $role) => Role::tryFrom($role))->filter()->values();
    }

    /**
     * Peran penyetuju yang dapat dipilih untuk sebuah jabatan.
     *
     * @return array<string, string>
     */
    public static function approverRoleOptions(): array
    {
        return collect([Role::AreaManager, Role::GmSalesDistribution, Role::DirekturUtama, Role::DirekturKeuangan])
            ->mapWithKeys(fn (Role $role) => [$role->value => $role->label()])->all();
    }

    /**
     * @return Collection<string, ApprovalPosition>
     */
    public static function byCode(): Collection
    {
        return self::orderBy('rank')->orderBy('id')->get()->keyBy('code');
    }
}
