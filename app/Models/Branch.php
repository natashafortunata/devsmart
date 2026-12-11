<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'area_id', 'code', 'name', 'address'])]
class Branch extends Model
{
    use HasFactory, RecordsAudit;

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
     * Cabang dalam cakupan akses pengguna, sama dengan cakupan pengajuan yang dapat dilihatnya (Submission::visibleTo):
     * user cabang hanya cabangnya, Area Manager cabang di areanya, AOM tanpa area dan Direktur PT cabang di PT-nya.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        match (true) {
            $user->role->seesAllBranches(), (bool) $user->secondary_role?->seesAllBranches() => null,
            $user->role->isBranchUser() => $query->whereKey($user->branch_id),
            $user->role->isAreaLevel() && $user->area_id !== null => $query->where('area_id', $user->area_id),
            $user->role === Role::AreaOperationManager, $user->role === Role::DirekturPt => $query->where('company_id', $user->company_id),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
