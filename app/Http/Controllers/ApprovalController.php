<?php

namespace App\Http\Controllers;

use App\Models\ApprovalStep;
use App\Services\ApprovalRouter;
use App\Services\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function __construct(private SubmissionWorkflow $workflow) {}

    public function index(Request $request, ApprovalRouter $router): Response
    {
        // pendingFor() sudah memuat cabang, perusahaan, pembuat, dan pengaju setiap pengajuan.
        $steps = $router->pendingFor($request->user());

        return Inertia::render('Approvals/Index', [
            'steps' => $steps->map(fn (ApprovalStep $step) => [
                'id' => $step->id,
                'href' => route('submissions.show', $step->submission),
                'role' => $step->roleLabel(),
                'submitted' => $step->submission->submitted_at?->diffForHumans(),
                'number' => $step->submission->number,
                'customer' => $step->submission->customer_name,
                'deviations' => $step->submission->deviationTypeEnums()->map->label()->values()->all(),
                'branch' => $step->submission->branch->name.' ('.$step->submission->company->code.')',
                'disbursement' => rupiah($step->submission->disbursement),
                'ltv' => persen($step->submission->ltv_requested),
                'submitter' => $step->submission->submitter?->name,
            ])->values()->all(),
        ]);
    }

    public function approve(Request $request, ApprovalStep $step): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        // Approver memakai tanda tangan tersimpan di profil; gambar/unggah dari formulir diabaikan.
        $this->workflow->approve($step->load('submission.company', 'submission.branch'), $request->user(), (string) $request->input('password'), $request->input('note'));

        if (! auth()->check()) {
            return redirect()->route('login')->withErrors(['username' => 'Akun dikunci karena 3 kali salah kata sandi. Hubungi Admin.']);
        }

        return redirect()->route('submissions.show', $step->submission_id)->with('success', 'Pengajuan disetujui.');
    }

    public function reject(Request $request, ApprovalStep $step): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']], [], ['note' => 'catatan penolakan']);
        $this->workflow->reject($step->load('submission.company', 'submission.branch'), $request->user(), $data['note']);

        return redirect()->route('submissions.show', $step->submission_id)->with('success', 'Pengajuan ditolak dan diarsipkan.');
    }

    public function return(Request $request, ApprovalStep $step): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']], [], ['note' => 'catatan revisi']);
        $this->workflow->returnForRevision($step->load('submission.company', 'submission.branch'), $request->user(), $data['note']);

        return redirect()->route('submissions.show', $step->submission_id)->with('success', 'Pengajuan dikembalikan ke cabang untuk revisi.');
    }
}
