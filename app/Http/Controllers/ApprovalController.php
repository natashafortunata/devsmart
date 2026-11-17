<?php

namespace App\Http\Controllers;

use App\Models\ApprovalStep;
use App\Services\ApprovalRouter;
use App\Services\SubmissionWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function __construct(private SubmissionWorkflow $workflow) {}

    public function index(Request $request, ApprovalRouter $router): View
    {
        // pendingFor() sudah memuat cabang, perusahaan, pembuat, dan pengaju setiap pengajuan.
        $steps = $router->pendingFor($request->user());

        return view('approvals.index', compact('steps'));
    }

    public function approve(Request $request, ApprovalStep $step): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'string'],
            'note' => ['nullable', 'string', 'max:2000'],
            'signature_data' => ['nullable', 'string', 'required_without:signature_file'],
            'signature_file' => ['nullable', 'image', 'max:2048', 'required_without:signature_data'],
        ], ['signature_data.required_without' => 'Gambar atau unggah tanda tangan terlebih dahulu.', 'signature_file.required_without' => 'Gambar atau unggah tanda tangan terlebih dahulu.']);

        $this->workflow->approve($step->load('submission.company', 'submission.branch'), $request->user(), (string) $request->input('password'), $request->input('signature_data'), $request->file('signature_file'), $request->input('note'));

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
