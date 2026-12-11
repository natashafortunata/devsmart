<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Submission;
use App\Models\User;
use App\Services\SubmissionWorkflow;
use App\Support\InertiaProps;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveController extends Controller
{
    public function __construct(private SubmissionWorkflow $workflow) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $this->filters($request);
        $scope = $this->scopeOptions($user);

        $submissions = $this->query($user, $filters)
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Archive/Index', [
            'submissions' => $submissions->through(fn (Submission $submission) => [
                'id' => $submission->id,
                'href' => route('submissions.show', $submission),
                'number' => $submission->number,
                'customer' => $submission->customer_name,
                'perihal' => $submission->perihal(),
                'branch' => self::shortName($submission->branch->name),
                'status' => InertiaProps::status($submission->status),
                'isApproved' => $submission->status === SubmissionStatus::Disetujui,
                'sbgNumber' => $submission->sbg_number,
                'canFillSbg' => $submission->sbgEditableBy($user),
                'needsSbg' => $submission->needsSbg(),
                'sbg' => InertiaProps::sbg($submission),
                'submitted' => tanggal($submission->submitted_at),
                'downloads' => $submission->downloads_count,
                'downloadUrl' => route('archive.download', $submission),
            ]),
            'filters' => array_map(fn ($value) => (string) $value, $filters),
            'companies' => $scope['companies'],
            'areas' => $scope['areas'],
            'branches' => $scope['branches'],
            'today' => today()->toDateString(),
            'exportUrl' => route('archive.export', array_filter($filters, fn ($value) => $value !== null)),
        ]);
    }

    /**
     * Excel daftar arsip sesuai filter yang sedang dipakai (semua halaman, bukan hanya halaman yang tampil).
     */
    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);
        $path = tempnam(sys_get_temp_dir(), 'arsip').'.xlsx';
        $number = 0;

        $rows = (function () use ($request, $filters, &$number) {
            foreach ($this->query($request->user(), $filters)->lazy(500) as $submission) {
                yield [
                    ++$number,
                    $submission->submitted_at?->format('d-m-Y H:i:s') ?? '',
                    $submission->company->name,
                    self::shortName($submission->branch->area?->name ?? ''),
                    self::shortName($submission->branch->name),
                    $submission->number,
                    $submission->customer_name,
                    $submission->finished_at?->format('d-m-Y H:i:s') ?? '',
                    $submission->sbg_number ?? '',
                    $submission->downloads_count,
                ];
            }
        })();

        XlsxWriter::write(
            $path,
            'Arsip',
            ['No', 'Tanggal Pengajuan', 'Nama PT', 'Nama Area', 'Nama Cabang', 'Nomor Pengajuan', 'Nama Nasabah', 'Tanggal Selesai', 'Nomor SBG', 'Jumlah Unduhan'],
            $rows,
            [6, 20, 34, 22, 26, 24, 30, 20, 24, 10],
        );

        $suffix = match (true) {
            $filters['from'] !== null && $filters['to'] !== null && $filters['from'] !== $filters['to'] => str_replace('-', '', $filters['from']).'-'.str_replace('-', '', $filters['to']),
            $filters['from'] !== null => str_replace('-', '', $filters['from']).($filters['to'] === null ? '-dst' : ''),
            $filters['to'] !== null => 'sd-'.str_replace('-', '', $filters['to']),
            default => 'semua',
        };

        return response()->download($path, "arsip-{$suffix}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Pengajuan selesai (disetujui atau ditolak) dalam cakupan pengguna, disaring dan diurutkan dari tanggal pengajuan terbaru.
     *
     * @param  array{from: ?string, to: ?string, number: ?string, company_id: ?string, area_id: ?string, branch_id: ?string, sbg: ?string}  $filters
     * @return Builder<Submission>
     */
    private function query(User $user, array $filters): Builder
    {
        return Submission::query()
            ->visibleTo($user)
            ->whereIn('status', [SubmissionStatus::Disetujui, SubmissionStatus::Ditolak])
            ->with(['branch.area', 'company'])
            ->withCount('downloads')
            ->when($filters['from'], fn (Builder $query, string $from) => $query->whereDate('submitted_at', '>=', $from))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->whereDate('submitted_at', '<=', $to))
            ->when($filters['number'], fn (Builder $query, string $number) => $query->whereLike('number', "%{$number}%"))
            ->when($filters['company_id'], fn (Builder $query, string $companyId) => $query->where('company_id', $companyId))
            ->when($filters['area_id'], fn (Builder $query, string $areaId) => $query->whereIn('branch_id', Branch::query()->where('area_id', $areaId)->select('id')))
            ->when($filters['branch_id'], fn (Builder $query, string $branchId) => $query->where('branch_id', $branchId))
            ->when($filters['sbg'], fn (Builder $query, string $sbg) => $query->whereLike('sbg_number', "%{$sbg}%"))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');
    }

    /**
     * Filter arsip: rentang tanggal pengajuan, nomor pengajuan, PT, area, cabang, dan nomor SBG. Tanggal "s/d" yang lebih
     * awal dari tanggal mulai ditukar otomatis.
     *
     * @return array{from: ?string, to: ?string, number: ?string, company_id: ?string, area_id: ?string, branch_id: ?string, sbg: ?string}
     */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'number' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'integer'],
            'area_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'sbg' => ['nullable', 'string', 'max:100'],
        ], [
            'from.date_format' => 'Tanggal mulai tidak valid.',
            'to.date_format' => 'Tanggal sampai dengan tidak valid.',
            'from.before_or_equal' => 'Tanggal mulai tidak boleh melewati hari ini.',
            'to.before_or_equal' => 'Tanggal sampai dengan tidak boleh melewati hari ini.',
        ]);

        if (isset($data['from'], $data['to']) && $data['to'] < $data['from']) {
            [$data['from'], $data['to']] = [$data['to'], $data['from']];
        }

        return collect(['from', 'to', 'number', 'company_id', 'area_id', 'branch_id', 'sbg'])
            ->mapWithKeys(fn (string $key) => [$key => isset($data[$key]) && $data[$key] !== '' ? (string) $data[$key] : null])
            ->all();
    }

    /**
     * Pilihan PT, area, dan cabang untuk filter, terbatas pada cakupan akses pengguna: user dengan satu cabang hanya melihat
     * cabang itu (beserta area dan PT-nya), Area Manager hanya areanya.
     *
     * @return array{companies: array<int, array{id: string, name: string}>, areas: array<int, array{id: string, companyId: string, name: string}>, branches: array<int, array{id: string, companyId: string, areaId: string, name: string}>}
     */
    private function scopeOptions(User $user): array
    {
        $branches = Branch::query()->visibleTo($user)->orderBy('name')->get(['id', 'company_id', 'area_id', 'name']);

        return [
            'companies' => Company::query()->whereIn('id', $branches->pluck('company_id')->unique())->orderBy('name')->get(['id', 'name'])
                ->map(fn (Company $company) => ['id' => (string) $company->id, 'name' => $company->name])->all(),
            'areas' => Area::query()->whereIn('id', $branches->pluck('area_id')->filter()->unique())->orderBy('name')->get(['id', 'company_id', 'name'])
                ->map(fn (Area $area) => ['id' => (string) $area->id, 'companyId' => (string) $area->company_id, 'name' => self::shortName($area->name)])->all(),
            'branches' => $branches->map(fn (Branch $branch) => [
                'id' => (string) $branch->id,
                'companyId' => (string) $branch->company_id,
                'areaId' => (string) $branch->area_id,
                'name' => self::shortName($branch->name),
            ])->all(),
        ];
    }

    /**
     * Nama area/cabang tanpa awalan "Area" atau "Cabang" (mis. "Cabang Jeneponto" menjadi "Jeneponto"), karena judul kolom
     * sudah menyebutkannya.
     */
    private static function shortName(string $name): string
    {
        return preg_replace('/^(area|cabang)\s+/i', '', trim($name)) ?: $name;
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
