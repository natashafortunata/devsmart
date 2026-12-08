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
     * @return array<int, array{sequence: int, role: Role, assigned_user_id: int|null, assigned_title: string|null, sheet: int, is_wet_signature: bool}>
     */
    public function plan(Submission $submission, ApprovalPosition $highest): array
    {
        $roles = $this->rolesFor($highest);

        // Direksi PT ikut setelah Area Manager jika pengajuan naik sampai level Direktur Utama.
        if ($roles->contains(Role::DirekturUtama)) {
            $roles = $roles->push(Role::DirekturPt)->sortBy(fn (Role $role) => $role->approvalSequence())->values();
        }

        return $roles->flatMap(fn (Role $role) => $role === Role::DirekturPt
            ? $this->directorSteps($submission)
            : [$this->step($role)])->all();
    }

    /**
     * Satu langkah per Direksi PT penandatangan (mis. GCDA: Direktur Utama dan Direktur), disetujui bersamaan
     * pada level yang sama. Tanpa akun Direksi terdaftar, tetap satu langkah Direktur PT.
     *
     * @return list<array{sequence: int, role: Role, assigned_user_id: int|null, assigned_title: string|null, sheet: int, is_wet_signature: bool}>
     */
    private function directorSteps(Submission $submission): array
    {
        $company = $submission->company;
        $isWet = ! $company->director_has_access;
        $directors = $company->signingDirectors()->get();

        if ($directors->isEmpty()) {
            return [$this->step(Role::DirekturPt, isWet: $isWet)];
        }

        return $directors->map(fn (User $director) => $this->step(Role::DirekturPt, $director, $isWet))->all();
    }

    /**
     * @return array{sequence: int, role: Role, assigned_user_id: int|null, assigned_title: string|null, sheet: int, is_wet_signature: bool}
     */
    private function step(Role $role, ?User $assignee = null, bool $isWet = false): array
    {
        return [
            'sequence' => $role->approvalSequence(),
            'role' => $role,
            'assigned_user_id' => $assignee?->id,
            'assigned_title' => $assignee ? ($assignee->position ?: $role->label()) : null,
            'sheet' => $role->approvalSheet(),
            'is_wet_signature' => $isWet,
        ];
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

        if ($step->assigned_user_id !== null) {
            return $query->whereKey($step->assigned_user_id);
        }

        return match ($step->role) {
            Role::AreaManager => $query->where('area_id', $submission->branch->area_id),
            Role::DirekturPt => $query->where('company_id', $submission->company_id),
            default => $query,
        };
    }

    /**
     * Dicek tanpa kueri per langkah: pejabat utama dibandingkan langsung, delegasi aktif dimuat sekali per request.
     */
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

        if ($this->isPrimaryApproverFor($user, $step)) {
            return true;
        }

        return $this->delegatorsOf($user)->contains(fn (User $delegator) => $this->isPrimaryApproverFor($delegator, $step));
    }

    /**
     * Sama dengan primaryApprovers(), tetapi untuk satu pengguna tanpa kueri.
     */
    private function isPrimaryApproverFor(User $candidate, ApprovalStep $step): bool
    {
        if (! $candidate->is_active || $candidate->is_alternate || $candidate->role !== $step->role) {
            return false;
        }

        if ($step->assigned_user_id !== null) {
            return $candidate->id === $step->assigned_user_id;
        }

        return match ($step->role) {
            Role::AreaManager => $candidate->area_id === $step->submission->branch->area_id,
            Role::DirekturPt => $candidate->company_id === $step->submission->company_id,
            default => true,
        };
    }

    /**
     * Pejabat yang mendelegasikan kepada pengguna ini pada periode aktif.
     *
     * @return Collection<int, User>
     */
    private function delegatorsOf(User $user): Collection
    {
        return $this->remember("delegators.{$user->id}", fn () => User::query()
            ->whereIn('id', Delegation::active()->where('to_user_id', $user->id)->select('from_user_id'))
            ->get());
    }

    /**
     * Simpan hasil perhitungan selama satu request (badge sidebar, dashboard, dan halaman Persetujuan memakai hasil yang sama).
     *
     * @template TValue
     *
     * @param  \Closure(): TValue  $callback
     * @return TValue
     */
    private function remember(string $key, \Closure $callback): mixed
    {
        $attributes = request()->attributes;
        $key = 'approval_router.'.$key;

        if (! $attributes->has($key)) {
            $attributes->set($key, $callback());
        }

        return $attributes->get($key);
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

        return $this->remember("pending.{$user->id}", function () use ($user) {
            // Hanya langkah dengan peran yang mungkin ditangani pengguna ini (perannya sendiri, peran pemberi delegasi,
            // dan langkah Area Manager untuk GM pada BR-24).
            $roles = $this->delegatorsOf($user)->pluck('role')->push($user->role);
            if ($roles->contains(Role::GmSalesDistribution)) {
                $roles->push(Role::AreaManager);
            }

            return ApprovalStep::query()
                ->where('status', ApprovalStep::STATUS_WAITING)
                ->where('is_wet_signature', false)
                ->whereIn('role', $roles->map(fn (Role $role) => $role->value)->unique()->values())
                ->whereHas('submission', fn (Builder $query) => $query->whereColumn('submissions.current_sequence', 'approval_steps.sequence'))
                ->with(['submission.branch', 'submission.company', 'submission.submitter', 'submission.creator'])
                ->get()
                ->filter(fn (ApprovalStep $step) => $this->canAct($user, $step))
                ->values();
        });
    }
}
