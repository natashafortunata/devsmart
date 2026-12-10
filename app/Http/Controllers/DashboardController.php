<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Company;
use App\Models\Submission;
use App\Services\ApprovalRouter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ApprovalRouter $router): View
    {
        $user = $request->user();
        $visible = fn () => Submission::query()->visibleTo($user);

        $counts = $visible()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $pendingSteps = $router->pendingFor($user);

        // Kartu "Nomor SBG belum diisi" hanya untuk Kasir, Kepala Cabang, AM, AOM, Bisnis & Operasional, dan Internal Control & Audit.
        $showSbgReminder = $user->role->seesSbgReminder();
        $needsSbg = ! $showSbgReminder ? collect() : $visible()->where('status', SubmissionStatus::Disetujui)->whereNull('sbg_number')->latest('finished_at')->limit(5)->get();
        $needsWetSignature = $user->hasRole(Role::Admin)
            ? Submission::where('status', SubmissionStatus::Disetujui)->where('requires_wet_signature', true)->whereNull('wet_signature_path')->with('company')->get()
            : collect();

        $canCreate = $user->canCreateSubmissions();
        $drafts = $canCreate
            ? Submission::whereIn('branch_id', $user->draftingBranchIds())->whereIn('status', [SubmissionStatus::Draf, SubmissionStatus::PerluRevisi])->latest('updated_at')->limit(5)->get()
            : collect();

        $recent = $visible()->with(['branch', 'company'])->latest('updated_at')->limit(8)->get();

        // Ringkasan seluruh perusahaan untuk peran yang melihat semua cabang (mis. Internal Control & Audit).
        $companySummary = $user->role->seesAllBranches()
            ? Company::ordered()->get()->map(fn (Company $company) => [
                'company' => $company,
                'counts' => Submission::where('company_id', $company->id)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'sbg_missing' => ! $showSbgReminder ? 0 : Submission::where('company_id', $company->id)->where('status', SubmissionStatus::Disetujui)->whereNull('sbg_number')->count(),
            ])
            : collect();

        return view('dashboard', compact('counts', 'pendingSteps', 'showSbgReminder', 'needsSbg', 'needsWetSignature', 'drafts', 'canCreate', 'recent', 'companySummary'));
    }
}
