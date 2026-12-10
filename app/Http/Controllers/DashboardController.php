<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Company;
use App\Models\Submission;
use App\Services\ApprovalRouter;
use App\Support\InertiaProps;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ApprovalRouter $router): Response
    {
        $user = $request->user();
        $visible = fn () => Submission::query()->visibleTo($user);

        $counts = $visible()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $pendingSteps = $router->pendingFor($user);

        // Kartu "Nomor SBG belum diisi": semua peran kecuali Direktur dan GM (lihat Role::seesSbgReminder()).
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

        $cards = collect([
            [SubmissionStatus::Draf, 'from-slate-500 to-slate-600'],
            [SubmissionStatus::MenungguApproval, 'from-amber-500 to-amber-600'],
            [SubmissionStatus::PerluRevisi, 'from-orange-500 to-orange-600'],
            [SubmissionStatus::Disetujui, 'from-emerald-500 to-emerald-600'],
            [SubmissionStatus::Ditolak, 'from-rose-500 to-rose-600'],
        ]);

        return Inertia::render('Dashboard', [
            'cards' => $cards->map(fn (array $card) => [
                'value' => $card[0]->value,
                'label' => $card[0]->label(),
                'color' => $card[1],
                'count' => (int) ($counts[$card[0]->value] ?? 0),
                'href' => route('submissions.index', ['status' => $card[0]->value]),
            ])->all(),
            'isApprover' => $user->isApproverInAnyPosition(),
            'pending' => $pendingSteps->take(5)->map(fn ($step) => [
                'id' => $step->id,
                'href' => route('submissions.show', $step->submission),
                'title' => $step->submission->number.' · '.$step->submission->customer_name,
                'detail' => $step->submission->branch->name.' · '.$step->submission->perihal(),
                'time' => $step->submission->submitted_at?->diffForHumans(),
            ])->values()->all(),
            'canCreate' => $canCreate,
            'isBranchUser' => $user->role->isBranchUser(),
            'drafts' => $drafts->map(fn (Submission $draft) => [
                'id' => $draft->id,
                'href' => route('submissions.show', $draft),
                'customer' => $draft->customer_name,
                'updated' => $draft->updated_at->diffForHumans(),
                'status' => InertiaProps::status($draft->status),
            ])->all(),
            'companySummary' => $companySummary->map(fn (array $row) => [
                'company' => InertiaProps::company($row['company']),
                'counts' => $cards->mapWithKeys(fn (array $card) => [$card[0]->value => (int) ($row['counts'][$card[0]->value] ?? 0)])->all(),
                'sbgMissing' => $row['sbg_missing'],
            ])->all(),
            'recent' => $recent->map(fn (Submission $item) => [
                'id' => $item->id,
                'href' => route('submissions.show', $item),
                'number' => $item->number ?? 'Draf #'.$item->id,
                'customer' => $item->customer_name,
                'branch' => $item->branch->name,
                'company' => $item->company->code,
                'status' => InertiaProps::status($item->status),
                'updated' => $item->updated_at->diffForHumans(),
            ])->all(),
            'needsWetSignature' => $needsWetSignature->map(fn (Submission $item) => [
                'id' => $item->id,
                'href' => route('submissions.show', $item),
                'number' => $item->number,
                'company' => $item->company->code,
            ])->all(),
            'showSbgReminder' => $showSbgReminder,
            // Cabang pengaju: klik nomor pengajuan membuka popup isi SBG; peran lain membuka detail.
            'needsSbg' => $needsSbg->map(fn (Submission $item) => [
                'id' => $item->id,
                'number' => $item->number,
                'href' => route('submissions.show', $item),
                'sbg' => $item->sbgEditableBy($user) ? InertiaProps::sbg($item) : null,
            ])->all(),
            'access' => [
                'role' => $user->roleLabel(),
                'company' => $user->company?->name ?? 'Holding / Pusat',
                'scope' => $user->role->seesAllBranches() ? 'Seluruh cabang' : ($user->branch?->name ?? $user->area?->name ?? $user->company?->code),
            ],
        ]);
    }
}
