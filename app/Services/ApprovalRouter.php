<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\ApprovalPosition;
use App\Models\ApprovalStep;
use App\Models\Delegation;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menyusun rute approval dari level tertinggi deviasi dan menentukan siapa yang berhak menyetujui.
 *
 * Urutan: Area Manager → Direktur PT (jika sampai level Direktur Utama) → GM S&D → Direktur Utama
 * (bersama Direktur Keuangan pada level tertinggi Master Pinjaman).
 */
class ApprovalRouter
{
    /**
     * Peran penyetuju untuk jabatan tertinggi: approval berjenjang mulai dari Area Manager, mencakup
     * semua jabatan aktif dengan urutan sampai jabatan tersebut (Master Jabatan).
     *
     * @return Collection<int, Role>
     */
    public function rolesFor(ApprovalPosition $highest): Collection
    {
        return ApprovalPosition::query()
            ->where('is_active', true)
            ->where('rank', '>', ApprovalPosition::NORMAL_RANK)
            ->where('rank', '<=', $highest->rank)
            ->get()
            ->push($highest)
            ->flatMap(fn (ApprovalPosition $position) => $position->roleEnums())
            ->push(Role::AreaManager)
            ->unique()
            ->sortBy(fn (Role $role) => $role->approvalSequence())
            ->values();
    }

    /**
     * @return array<int, array{sequence: int, role: Role, sheet: int, is_wet_signature: bool}>
     */
    public function plan(Submission $submission, ApprovalPosition $highest): array
    {
        $roles = $this->rolesFor($highest);

        // Direktur PT ikut setelah Area Manager jika pengajuan naik sampai level Direktur Utama.
        if ($roles->contains(Role::DirekturUtama)) {
            $roles = $roles->push(Role::DirekturPt)->sortBy(fn (Role $role) => $role->approvalSequence())->values();
        }

        return $roles->map(fn (Role $role) => [
            'sequence' => $role->approvalSequence(),
            'role' => $role,
            'sheet' => $role->approvalSheet(),
            'is_wet_signature' => $role === Role::DirekturPt && ! $submission->company->director_has_access,
        ])->all();
    }

    /**
     * Pejabat utama yang berwenang pada langkah ini (tanpa pejabat alternatif).
     *
     * @return Builder<User>
     */
    public function primaryApprovers(ApprovalStep $step): Builder
    {
        $submission = $step->submission;

        $query = User::query()->where('role', $step->role)->where('is_active', true)->where('is_alternate', false);

        return match ($step->role) {
            Role::AreaManager => $query->where('area_id', $submission->branch->area_id),
            Role::DirekturPt => $query->where('company_id', $submission->company_id),
            default => $query,
        };
    }

    public function canAct(User $user, ApprovalStep $step): bool
    {
        if ($step->status !== ApprovalStep::STATUS_WAITING || $step->is_wet_signature) {
            return false;
        }

        if ($step->submission->current_sequence !== $step->sequence) {
            return false;
        }

        if ($user->id === $step->submission->submitted_by) {
            return false;
        }

        // Saat Kepala Cabang berhalangan, Area Manager mengajukan dan level Area Manager disetujui GM (BR-24).
        if ($step->role === Role::AreaManager && $step->submission->submitter?->role === Role::AreaManager) {
            return $user->role === Role::GmSalesDistribution && ! $user->is_alternate;
        }

        if ($this->primaryApprovers($step)->whereKey($user->id)->exists()) {
            return true;
        }

        return Delegation::active()
            ->where('to_user_id', $user->id)
            ->whereIn('from_user_id', $this->primaryApprovers($step)->select('id'))
            ->exists();
    }

    /**
     * Semua user yang perlu menerima notifikasi untuk langkah ini (pejabat utama dan penerima delegasi aktif).
     *
     * @return Collection<int, User>
     */
    public function recipients(ApprovalStep $step): Collection
    {
        $primary = $this->primaryApprovers($step)->get();
        $delegates = User::whereIn('id', Delegation::active()->whereIn('from_user_id', $primary->pluck('id'))->pluck('to_user_id'))->get();

        return $primary->merge($delegates)->unique('id')->values();
    }

    /**
     * Langkah approval yang sedang menunggu keputusan user ini.
     *
     * @return Collection<int, ApprovalStep>
     */
    public function pendingFor(User $user): Collection
    {
        if (! $user->isApproverInAnyPosition()) {
            return new \Illuminate\Database\Eloquent\Collection;
        }

        return ApprovalStep::query()
            ->where('status', ApprovalStep::STATUS_WAITING)
            ->where('is_wet_signature', false)
            ->whereHas('submission', fn (Builder $query) => $query->whereColumn('submissions.current_sequence', 'approval_steps.sequence'))
            ->with(['submission.branch', 'submission.company'])
            ->get()
            ->filter(fn (ApprovalStep $step) => $this->canAct($user, $step))
            ->values();
    }
}
