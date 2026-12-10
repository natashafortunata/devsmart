<?php

namespace App\Http\Controllers;

use App\Enums\DeviationType;
use App\Enums\SubmissionStatus;
use App\Models\Branch;
use App\Models\Submission;
use App\Services\SubmissionWorkflow;
use App\Support\InertiaProps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveController extends Controller
{
    public function __construct(private SubmissionWorkflow $workflow) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only(['q', 'sbg', 'branch_id', 'type', 'status', 'from', 'to', 'sbg_missing']);

        $submissions = Submission::query()
            ->visibleTo($user)
            ->whereIn('status', [SubmissionStatus::Disetujui, SubmissionStatus::Ditolak])
            ->with(['branch', 'company'])
            ->withCount('downloads')
            ->when($filters['q'] ?? null, fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('number', 'like', "%{$term}%")->orWhere('customer_name', 'like', "%{$term}%")))
            ->when($filters['sbg'] ?? null, fn (Builder $query, string $sbg) => $query->where('sbg_number', 'like', "%{$sbg}%"))
            ->when($filters['sbg_missing'] ?? null, fn (Builder $query) => $query->where('status', SubmissionStatus::Disetujui)->whereNull('sbg_number'))
            ->when($filters['branch_id'] ?? null, fn (Builder $query, string $branchId) => $query->where('branch_id', $branchId))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->whereJsonContains('deviation_types', $type))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->whereDate('finished_at', '>=', $from))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->whereDate('finished_at', '<=', $to))
            ->latest('finished_at')
            ->paginate(15)
            ->withQueryString();

        $branches = Branch::query()
            ->when(! $user->role->seesAllBranches(), fn (Builder $query) => $query->whereIn('id', Submission::query()->visibleTo($user)->select('branch_id')))
            ->orderBy('name')->get();

        return Inertia::render('Archive/Index', [
            'submissions' => $submissions->through(fn (Submission $submission) => [
                'id' => $submission->id,
                'href' => route('submissions.show', $submission),
                'number' => $submission->number,
                'customer' => $submission->customer_name,
                'perihal' => $submission->perihal(),
                'branch' => $submission->branch->name,
                'company' => $submission->company->code,
                'status' => InertiaProps::status($submission->status),
                'isApproved' => $submission->status === SubmissionStatus::Disetujui,
                'sbgNumber' => $submission->sbg_number,
                'canFillSbg' => $submission->sbgEditableBy($user),
                'needsSbg' => $submission->needsSbg(),
                'sbg' => InertiaProps::sbg($submission),
                'finished' => tanggal($submission->finished_at, false),
                'downloads' => $submission->downloads_count,
                'downloadUrl' => route('archive.download', $submission),
            ]),
            'filters' => [
                'q' => (string) ($filters['q'] ?? ''),
                'sbg' => (string) ($filters['sbg'] ?? ''),
                'branch_id' => (string) ($filters['branch_id'] ?? ''),
                'type' => (string) ($filters['type'] ?? ''),
                'status' => (string) ($filters['status'] ?? ''),
                'from' => (string) ($filters['from'] ?? ''),
                'to' => (string) ($filters['to'] ?? ''),
                'sbg_missing' => (bool) ($filters['sbg_missing'] ?? false),
            ],
            'branches' => $branches->map(fn (Branch $branch) => ['id' => (string) $branch->id, 'name' => $branch->name])->all(),
            'types' => collect(DeviationType::cases())->map(fn (DeviationType $type) => ['value' => $type->value, 'label' => $type->label()])->all(),
        ]);
    }

    public function download(Request $request, Submission $submission): StreamedResponse
    {
        $user = $request->user();
        abort_unless(Submission::query()->visibleTo($user)->whereKey($submission->id)->exists(), 403);
        abort_unless($submission->status->isFinal() && $submission->final_pdf_path, 404, 'PDF final belum tersedia.');

        if (! Storage::exists($submission->final_pdf_path)) {
            $this->workflow->storeFinalPdf($submission);
        }

        $submission->downloads()->create([
            'user_id' => $user->id,
            // Unduhan pengaju (termasuk pengganti Kepala Cabang) atau user cabang tersebut dihitung untuk retensi arsip.
            'counts_for_retention' => ($user->role->isBranchUser() && $user->branch_id === $submission->branch_id) || $user->id === $submission->submitted_by,
        ]);
        $this->workflow->log($submission, $user, 'arsip_diunduh');

        return Storage::download($submission->final_pdf_path, str_replace('/', '-', $submission->number).'.pdf');
    }

    public function updateSbg(Request $request, Submission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($submission->sbgEditableBy($user), 403, 'Nomor SBG diisi Kepala Cabang atau Teller cabang pengaju setelah pengajuan disetujui.');

        $data = $request->validate(['sbg_number' => ['required', 'string', 'max:100']], [
            'sbg_number.required' => 'Nomor SBG wajib diisi.',
            'sbg_number.max' => 'Nomor SBG maksimal 100 karakter.',
        ]);
        $previous = $submission->sbg_number;
        $submission->update(['sbg_number' => $data['sbg_number'], 'sbg_updated_by' => $user->id, 'sbg_updated_at' => now()]);
        $this->workflow->log($submission, $user, 'sbg_diperbarui', ($previous ? $previous.' → ' : '').$data['sbg_number']);

        return back()->with('success', 'Nomor SBG tersimpan.');
    }

    public function uploadWetSignature(Request $request, Submission $submission): RedirectResponse
    {
        abort_unless($submission->requires_wet_signature && $submission->status === SubmissionStatus::Disetujui, 403);

        $request->validate(['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240']], [], ['file' => 'hasil pindai']);

        if ($submission->wet_signature_path) {
            Storage::delete($submission->wet_signature_path);
        }

        $submission->update([
            'wet_signature_path' => $request->file('file')->store('arsip/'.$submission->id),
            'wet_signature_uploaded_by' => $request->user()->id,
            'wet_signature_uploaded_at' => now(),
        ]);
        $this->workflow->log($submission, $request->user(), 'tanda_tangan_basah_diunggah', 'Lembar 1 bertanda tangan basah Direktur PT '.$submission->company->code);

        return back()->with('success', 'Hasil pindai lembar 1 bertanda tangan basah tersimpan di arsip.');
    }

    public function downloadWetSignature(Request $request, Submission $submission): StreamedResponse
    {
        abort_unless(Submission::query()->visibleTo($request->user())->whereKey($submission->id)->exists() && $submission->wet_signature_path, 404);

        $submission->downloads()->create(['user_id' => $request->user()->id, 'counts_for_retention' => false]);

        return Storage::download($submission->wet_signature_path, 'lembar-1-ttd-basah-'.str_replace('/', '-', $submission->number).'.'.pathinfo($submission->wet_signature_path, PATHINFO_EXTENSION));
    }
}
