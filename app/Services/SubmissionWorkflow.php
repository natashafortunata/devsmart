<?php

namespace App\Services;

use App\Enums\AttachmentType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\ApprovalPosition;
use App\Models\ApprovalStep;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Alur pengajuan: Ajukan → persetujuan berjenjang → Disetujui / Ditolak / Perlu Revisi.
 */
class SubmissionWorkflow
{
    public function __construct(
        private DeviationEvaluator $evaluator,
        private ApprovalRouter $router,
        private SignatureService $signatures,
        private SubmissionPdf $pdf,
    ) {}

    /**
     * Daftar hal yang masih kurang sebelum pengajuan dapat diajukan.
     *
     * @return array<int, string>
     */
    public function missingRequirements(Submission $submission): array
    {
        $missing = [];
        $uploaded = $submission->attachments->pluck('type');

        foreach (AttachmentType::required() as $type) {
            if (! $uploaded->contains($type)) {
                $missing[] = 'Lampiran wajib belum diunggah: '.$type->label().'.';
            }
        }

        if (collect($submission->reasons)->filter()->isEmpty()) {
            $missing[] = 'Alasan pengajuan wajib diisi minimal satu butir.';
        }

        $evaluation = $this->evaluate($submission);

        foreach ($evaluation['errors'] as $error) {
            $missing[] = $error;
        }

        // Jenis deviasi yang dicentang pengaju harus sama dengan deviasi hasil evaluasi master.
        foreach ($this->evaluator->selectionProblems($submission->deviation_types ?? [], $evaluation) as $problem) {
            $missing[] = $problem;
        }

        if (empty($evaluation['deviations']) && empty($evaluation['errors'])) {
            $missing[] = 'Tidak ada nilai yang melewati batas normal, sehingga pengajuan deviasi tidak diperlukan.';
        }

        return $missing;
    }

    /**
     * @return array<string, mixed>
     */
    public function evaluate(Submission $submission): array
    {
        return $this->evaluator->evaluate(
            $submission->company,
            $submission->product_id,
            $submission->collaterals()->pluck('collateral_category_id')->all(),
            $submission->disbursement !== null ? (float) $submission->disbursement : null,
            $submission->ltv_requested !== null ? (float) $submission->ltv_requested : null,
            $submission->rate_requested !== null ? (float) $submission->rate_requested : null,
            $submission->admin_fee_requested !== null ? (float) $submission->admin_fee_requested : null,
            $submission->activeLoansTotal(fresh: true),
        );
    }

    /**
     * @throws ValidationException
     */
    public function submit(Submission $submission, User $user, string $password, ?string $drawnSignature): void
    {
        if (! $submission->status->isEditable()) {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini tidak dapat diajukan pada status '.$submission->status->label().'.']);
        }

        $missing = $this->missingRequirements($submission);
        if ($missing !== []) {
            throw ValidationException::withMessages(['requirements' => $missing]);
        }

        $this->ensureSignatureAvailable($user, $drawnSignature);
        $this->signatures->verifyPassword($user, $password);

        DB::transaction(function () use ($submission, $user, $drawnSignature): void {
            $evaluation = $this->evaluate($submission);
            $level = ApprovalPosition::where('code', $evaluation['level'])->firstOrFail();
            $isResubmission = $submission->status === SubmissionStatus::PerluRevisi;

            $submission->fill([
                'number' => $submission->number ?? $this->nextNumber($submission),
                'deviation_types' => array_keys($evaluation['deviations']),
                'loan_limit_normal' => $evaluation['normals']['loan_limit'],
                'ltv_normal' => $evaluation['normals']['ltv'],
                'rate_normal' => $evaluation['normals']['rate'],
                'admin_fee_normal' => $evaluation['normals']['admin_fee'],
                'stle' => $submission->stle ?? $evaluation['normals']['stle'],
                'route_level' => $level->code,
                'requires_wet_signature' => $evaluation['reaches_direktur_utama'] && ! $submission->company->director_has_access,
                'status' => SubmissionStatus::MenungguApproval,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
            ])->save();

            $submission->steps()->delete();
            $submission->signatures()->whereNotNull('approval_step_id')->delete();
            $submission->signatures()->where('action', 'mengajukan')->delete();

            foreach ($this->router->plan($submission, $level) as $step) {
                $submission->steps()->create($step + [
                    'status' => $step['is_wet_signature'] ? ApprovalStep::STATUS_MANUAL : ApprovalStep::STATUS_WAITING,
                ]);
            }

            $this->signatures->sign($submission, $user, 'mengajukan', $drawnSignature);
            $this->log($submission, $user, $isResubmission ? 'diajukan_ulang' : 'diajukan', 'Rute: '.$this->routeSummary($submission->fresh('steps')));
            $this->advance($submission->fresh());
        });
    }

    /**
     * @throws ValidationException
     */
    public function approve(ApprovalStep $step, User $user, string $password, ?string $note): void
    {
        $this->ensureCanAct($step, $user);
        $this->ensureSignatureAvailable($user, null);
        $this->signatures->verifyPassword($user, $password);

        DB::transaction(function () use ($step, $user, $note): void {
            $step->update(['status' => ApprovalStep::STATUS_APPROVED, 'decided_by' => $user->id, 'decided_at' => now(), 'note' => $note]);
            // Approver selalu memakai tanda tangan tersimpan; menggambar hanya untuk pengaju.
            $this->signatures->sign($step->submission, $user, 'menyetujui', null, $step);
            $this->log($step->submission, $user, 'disetujui', $step->roleLabel().($note ? ': '.$note : ''));
            $this->advance($step->submission->fresh());
        });
    }

    /**
     * @throws ValidationException
     */
    public function reject(ApprovalStep $step, User $user, string $note): void
    {
        $this->ensureCanAct($step, $user);

        DB::transaction(function () use ($step, $user, $note): void {
            $submission = $step->submission;
            $step->update(['status' => ApprovalStep::STATUS_REJECTED, 'decided_by' => $user->id, 'decided_at' => now(), 'note' => $note]);
            $submission->update(['status' => SubmissionStatus::Ditolak, 'current_sequence' => null, 'finished_at' => now()]);
            $this->log($submission, $user, 'ditolak', $step->roleLabel().': '.$note);
            $this->storeFinalPdf($submission->fresh());
            $this->notifyBranch($submission, 'Pengajuan ditolak', $submission->number.' ditolak oleh '.$step->roleLabel().'.', 'danger');
        });
    }

    /**
     * @throws ValidationException
     */
    public function returnForRevision(ApprovalStep $step, User $user, string $note): void
    {
        $this->ensureCanAct($step, $user);

        DB::transaction(function () use ($step, $user, $note): void {
            $submission = $step->submission;
            $step->update(['status' => ApprovalStep::STATUS_RETURNED, 'decided_by' => $user->id, 'decided_at' => now(), 'note' => $note]);
            $submission->update(['status' => SubmissionStatus::PerluRevisi, 'current_sequence' => null]);
            $this->log($submission, $user, 'dikembalikan', $step->roleLabel().': '.$note);
            $this->notifyBranch($submission, 'Pengajuan perlu revisi', $submission->number.' dikembalikan oleh '.$step->roleLabel().': '.$note, 'warning');
        });
    }

    public function cancel(Submission $submission, User $user): void
    {
        $submission->update(['status' => SubmissionStatus::Dibatalkan, 'finished_at' => now()]);
        $this->log($submission, $user, 'dibatalkan');
    }

    public function log(Submission $submission, ?User $user, string $action, ?string $note = null): void
    {
        $submission->logs()->create(['user_id' => $user?->id, 'action' => $action, 'note' => $note]);
    }

    public function routeSummary(Submission $submission): string
    {
        return $submission->steps->groupBy('sequence')
            ->map(fn (Collection $steps) => $steps->map(fn (ApprovalStep $step) => $step->roleLabel().($step->is_wet_signature ? ' (tanda tangan basah)' : ''))->implode(' & '))
            ->implode(' → ');
    }

    public function storeFinalPdf(Submission $submission): void
    {
        $path = 'arsip/'.$submission->id.'/'.str_replace('/', '-', $submission->number).'.pdf';
        Storage::put($path, $this->pdf->render($submission));
        $submission->update(['final_pdf_path' => $path]);
    }

    /**
     * Pindah ke kelompok langkah berikutnya, atau selesaikan pengajuan bila semua langkah sudah disetujui.
     */
    private function advance(Submission $submission): void
    {
        $waiting = $submission->steps()->where('status', ApprovalStep::STATUS_WAITING)->orderBy('sequence')->get();

        if ($waiting->isEmpty()) {
            $this->complete($submission);

            return;
        }

        $nextSequence = $waiting->first()->sequence;

        if ($submission->current_sequence === $nextSequence) {
            return;
        }

        $submission->update(['current_sequence' => $nextSequence]);

        foreach ($waiting->where('sequence', $nextSequence) as $step) {
            Notification::send(
                $this->router->recipients($step),
                new SubmissionNotification($submission, 'Menunggu persetujuan Anda', $submission->number.' dari '.$submission->branch->name.' menunggu persetujuan '.$step->roleLabel().'.', 'action'),
            );
        }
    }

    private function complete(Submission $submission): void
    {
        $submission->update(['status' => SubmissionStatus::Disetujui, 'current_sequence' => null, 'finished_at' => now()]);
        $this->log($submission, null, 'selesai', 'Semua level approval sudah menyetujui.');
        $this->storeFinalPdf($submission->fresh());
        $this->notifyBranch($submission, 'Pengajuan disetujui', $submission->number.' sudah disetujui. PDF final siap diunduh.', 'success');

        if ($submission->requires_wet_signature) {
            Notification::send(
                User::where('role', Role::Admin)->where('is_active', true)->get(),
                new SubmissionNotification($submission, 'Perlu tanda tangan basah', 'Cetak lembar 1 '.$submission->number.', minta tanda tangan basah Direktur PT '.$submission->company->code.', lalu unggah hasil pindainya ke arsip.', 'action'),
            );
        }
    }

    private function notifyBranch(Submission $submission, string $title, string $message, string $kind): void
    {
        $users = User::where('branch_id', $submission->branch_id)
            ->whereIn('role', [Role::KepalaCabang, Role::Teller])
            ->where('is_active', true)
            ->get()
            ->push($submission->submitter)
            ->filter()
            ->unique('id');

        Notification::send($users, new SubmissionNotification($submission, $title, $message, $kind));
    }

    /**
     * Dicek sebelum kata sandi agar pengguna tanpa tanda tangan tersimpan tidak menghabiskan percobaan kata sandi.
     *
     * @throws ValidationException
     */
    private function ensureSignatureAvailable(User $user, ?string $drawnSignature): void
    {
        if ($drawnSignature === null && ! $user->hasStoredSignature()) {
            throw ValidationException::withMessages(['signature' => SignatureService::missingStoredSignatureMessage()]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensureCanAct(ApprovalStep $step, User $user): void
    {
        if (! $this->router->canAct($user, $step)) {
            throw ValidationException::withMessages(['step' => 'Anda tidak berwenang memproses langkah approval ini.']);
        }
    }

    /**
     * Nomor memo: DEV/YYMM/[KODE CABANG]/XXX, nomor urut per cabang per bulan.
     */
    private function nextNumber(Submission $submission): string
    {
        $prefix = 'DEV/'.now()->format('ym').'/'.$submission->branch->code.'/';
        $last = Submission::where('number', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('number')->value('number');
        $next = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }
}
