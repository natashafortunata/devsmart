<?php

namespace App\Http\Controllers;

use App\Enums\AttachmentType;
use App\Enums\DeviationType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Branch;
use App\Models\CollateralCategory;
use App\Models\Company;
use App\Models\Delegation;
use App\Models\Product;
use App\Models\Submission;
use App\Models\SubmissionCollateral;
use App\Models\User;
use App\Notifications\SubmissionNotification;
use App\Services\ApprovalRouter;
use App\Services\DeviationEvaluator;
use App\Services\SignatureService;
use App\Services\SubmissionPdf;
use App\Services\SubmissionWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubmissionController extends Controller
{
    public function __construct(private SubmissionWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');

        $submissions = Submission::query()
            ->visibleTo($user)
            ->with(['branch', 'company', 'creator'])
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($request->query('q'), fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('number', 'like', "%{$term}%")
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhere('sbg_number', 'like', "%{$term}%")))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        $counts = Submission::query()->visibleTo($user)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('submissions.index', compact('submissions', 'status', 'counts'));
    }

    public function create(Request $request): View
    {
        $this->ensureCanCreate($request->user());

        return view('submissions.form', $this->formData($request->user(), new Submission([
            'transaction_type' => 'gadai_baru',
            'reasons' => [''],
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->ensureCanCreate($user);

        $data = $this->validated($request, $user);
        $collaterals = Arr::pull($data, 'collaterals');
        $activeLoans = Arr::pull($data, 'active_loans');
        $branch = Branch::with('company')->findOrFail($data['branch_id']);
        $stle = $this->stleFor($branch->company);

        $submission = DB::transaction(function () use ($data, $collaterals, $activeLoans, $branch, $user, $stle): Submission {
            $submission = Submission::create($data + [
                'company_id' => $branch->company_id,
                'created_by' => $user->id,
                'status' => SubmissionStatus::Draf,
            ]);
            $this->syncCollaterals($submission, $collaterals, $stle);
            $this->syncActiveLoans($submission, $activeLoans);

            return $submission;
        });

        $this->workflow->log($submission, $user, 'draf_dibuat');

        if (! $user->canSubmitSubmission($submission)) {
            $heads = User::where('branch_id', $branch->id)->where('role', Role::KepalaCabang)->where('is_active', true)->get();
            $standIns = User::whereIn('id', Delegation::active()->whereIn('from_user_id', $heads->pluck('id'))->pluck('to_user_id'))->get();

            Notification::send(
                $heads->merge($standIns)->unique('id'),
                new SubmissionNotification($submission, 'Draf baru dari '.$user->role->label(), $user->name.' membuat draf pengajuan untuk '.$submission->customer_name.'.', 'info'),
            );
        }

        return redirect()->route('submissions.show', $submission)->with('success', 'Draf tersimpan. Lengkapi lampiran wajib, lalu ajukan.');
    }

    public function show(Request $request, Submission $submission, ApprovalRouter $router, SignatureService $signatures): View
    {
        $this->ensureCanView($request->user(), $submission);

        $submission->load(['company', 'branch.area', 'product', 'collaterals.category', 'activeLoans', 'creator', 'submitter', 'attachments', 'steps.decider', 'steps.assignee', 'steps.signature', 'signatures', 'logs.user', 'sbgUpdater']);

        $user = $request->user();
        $submission->steps->each->setRelation('submission', $submission);
        $actionableStep = $submission->steps->first(fn ($step) => $router->canAct($user, $step));
        $evaluation = $this->workflow->evaluate($submission);
        $missing = $submission->status->isEditable() ? $this->workflow->missingRequirements($submission) : [];
        $qrCodes = $submission->signatures->mapWithKeys(fn ($signature) => [$signature->id => $signatures->qrDataUri($signatures->verificationUrl($signature))]);

        return view('submissions.show', [
            'submission' => $submission,
            'actionableStep' => $actionableStep,
            'evaluation' => $evaluation,
            'missing' => $missing,
            'canEdit' => $this->canEdit($user, $submission),
            'canSubmit' => $this->canSubmit($user, $submission),
            'canUpdateSbg' => $submission->status === SubmissionStatus::Disetujui && $user->role->isBranchUser() && $user->branch_id === $submission->branch_id,
            'qrCodes' => $qrCodes,
            'attachmentTypes' => AttachmentType::cases(),
            'route' => $submission->steps->isNotEmpty() ? $submission->steps->groupBy('sequence') : collect(),
        ]);
    }

    public function edit(Request $request, Submission $submission): View
    {
        abort_unless($this->canEdit($request->user(), $submission), 403, 'Pengajuan ini tidak dapat diubah.');

        return view('submissions.form', $this->formData($request->user(), $submission));
    }

    public function update(Request $request, Submission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canEdit($user, $submission), 403, 'Pengajuan ini tidak dapat diubah.');

        $data = $this->validated($request, $user, $submission);
        $collaterals = Arr::pull($data, 'collaterals');
        $activeLoans = Arr::pull($data, 'active_loans');
        unset($data['branch_id']);
        $stle = $this->stleFor($submission->company);

        DB::transaction(function () use ($submission, $data, $collaterals, $activeLoans, $stle): void {
            $submission->update($data);
            $this->syncCollaterals($submission, $collaterals, $stle);
            $this->syncActiveLoans($submission, $activeLoans);
        });
        $this->workflow->log($submission, $user, 'draf_diubah');

        return redirect()->route('submissions.show', $submission)->with('success', 'Perubahan tersimpan.');
    }

    public function destroy(Request $request, Submission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($submission->status === SubmissionStatus::Draf && $this->canEdit($user, $submission), 403);

        $this->workflow->cancel($submission, $user);

        return redirect()->route('submissions.index')->with('success', 'Draf dibatalkan.');
    }

    public function submit(Request $request, Submission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canSubmit($user, $submission), 403, 'Hanya Kepala Cabang atau penerima delegasinya yang dapat mengajukan dan menandatangani.');

        $request->validate([
            'password' => ['required', 'string'],
            'signature_source' => ['nullable', 'in:stored,draw'],
            'signature_data' => ['nullable', 'string', 'required_if:signature_source,draw'],
        ], ['signature_data.required_if' => 'Gambar tanda tangan terlebih dahulu.']);

        // Pengaju boleh menggambar tanda tangan atau memakai tanda tangan tersimpan di profil.
        $drawnSignature = $request->input('signature_source') === 'draw' ? $request->input('signature_data') : null;

        $this->workflow->submit($submission->load(['company', 'branch', 'attachments']), $user, (string) $request->input('password'), $drawnSignature);

        if (! auth()->check()) {
            return redirect()->route('login')->withErrors(['username' => 'Akun dikunci karena 3 kali salah kata sandi. Hubungi Admin.']);
        }

        return redirect()->route('submissions.show', $submission)->with('success', 'Pengajuan berhasil diajukan dan dikirim ke approver.');
    }

    public function evaluate(Request $request, DeviationEvaluator $evaluator): JsonResponse
    {
        $user = $request->user();
        $branch = $request->filled('branch_id') ? Branch::find($request->integer('branch_id')) : $user->branch;
        abort_if($branch === null, 422, 'Cabang belum dipilih.');

        $number = fn (string $key) => $request->filled($key) ? (float) $request->input($key) : null;

        return response()->json($evaluator->evaluate(
            $branch->company,
            $request->integer('product_id') ?: null,
            array_filter((array) $request->input('collateral_category_ids', [])),
            $number('disbursement'),
            $number('ltv_requested'),
            $number('rate_requested'),
            $number('admin_fee_requested'),
            $number('active_loans_total'),
        ));
    }

    public function pdf(Request $request, Submission $submission, SubmissionPdf $pdf): Response
    {
        $this->ensureCanView($request->user(), $submission);

        return response($pdf->render($submission), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="pratinjau-'.($submission->number ? str_replace('/', '-', $submission->number) : 'draf-'.$submission->id).'.pdf"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, User $user, ?Submission $submission = null): array
    {
        $branchIds = $user->draftingBranchIds();

        // Produk/kategori nonaktif tidak dapat dipilih lagi, kecuali sudah tercatat pada pengajuan yang sedang diubah.
        $currentCategoryIds = $submission?->collaterals()->pluck('collateral_category_id')->all() ?? [];
        $activeOrCurrent = fn (string $table, array $currentIds) => Rule::exists($table, 'id')
            ->where(fn (QueryBuilder $query) => $query->where(fn (QueryBuilder $inner) => $inner->where('is_active', true)->orWhereIn('id', $currentIds)));

        $selected = fn (DeviationType $type) => in_array($type->value, (array) $request->input('deviation_types', []), true);

        $data = $request->validate([
            // Jenis deviasi yang diajukan (checklist); isian deviasi hanya wajib untuk jenis yang dicentang.
            'deviation_types' => ['required', 'array', 'min:1'],
            'deviation_types.*' => ['distinct', Rule::in(array_map(fn (DeviationType $type) => $type->value, DeviationType::checklist()))],
            'branch_id' => [$branchIds->count() > 1 && $request->isMethod('post') ? 'required' : 'nullable', Rule::in($branchIds->all())],
            'transaction_type' => ['required', Rule::in(array_keys(Submission::TRANSACTION_TYPES))],
            'product_id' => ['required', $activeOrCurrent('products', array_filter([$submission?->product_id]))],
            'collaterals' => ['required', 'array', 'min:1', 'max:20'],
            'collaterals.*.collateral_category_id' => ['required', $activeOrCurrent('collateral_categories', $currentCategoryIds)],
            'collaterals.*.description' => ['required', 'string', 'max:500'],
            'collaterals.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'collaterals.*.unit' => ['required', 'string', 'max:20'],
            'collaterals.*.karat' => ['required', 'integer', 'min:1', 'max:99'],
            'collaterals.*.max_karat' => ['nullable', 'integer', 'min:1', 'max:99'],
            'collaterals.*.gross_weight' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'collaterals.*.net_weight' => ['required', 'numeric', 'min:0.01', 'max:99999', 'lte:collaterals.*.gross_weight'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'disbursement' => ['required', 'numeric', 'min:0'],
            'total_outstanding' => ['nullable', 'numeric', 'min:0'],
            'ltv_requested' => [Rule::requiredIf($selected(DeviationType::Ltv)), 'nullable', 'numeric', 'min:0', 'max:999'],
            'rate_requested' => [Rule::requiredIf($selected(DeviationType::Rate)), 'nullable', 'numeric', 'min:0', 'max:99'],
            // Kosong = biaya administrasi normal; 0 berarti dibebaskan seluruhnya (tetap Deviasi Biaya Administrasi).
            'admin_fee_requested' => [Rule::requiredIf($selected(DeviationType::BiayaAdministrasi)), 'nullable', 'numeric', 'min:0'],
            // Rincian pinjaman aktif nasabah (Deviasi One Obligor); kosong bila nasabah tidak memiliki pinjaman aktif.
            'active_loans' => [Rule::requiredIf($selected(DeviationType::OneObligor)), 'nullable', 'array', 'max:50'],
            'active_loans.*.disbursed_on' => ['required', 'date', 'before_or_equal:today'],
            'active_loans.*.sbg_number' => ['required', 'string', 'max:50', 'distinct'],
            'active_loans.*.amount' => ['required', 'numeric', 'min:1'],
            'reasons' => ['required', 'array', 'min:1'],
            'reasons.*' => ['nullable', 'string', 'max:2000'],
        ], [
            'collaterals.required' => 'Isi minimal satu barang jaminan.',
            'deviation_types.required' => 'Pilih minimal satu jenis deviasi yang diajukan.',
            'ltv_requested.required' => 'LTV yang diminta wajib diisi karena Deviasi LTV dicentang.',
            'rate_requested.required' => 'Rate sewa yang diminta wajib diisi karena Deviasi Sewa (Rate) dicentang.',
            'admin_fee_requested.required' => 'Biaya administrasi yang diajukan wajib diisi karena Deviasi Biaya Administrasi dicentang.',
            'active_loans.required' => 'Rinci minimal satu pinjaman aktif nasabah karena Deviasi One Obligor dicentang.',
        ], [
            'customer_name' => 'nama nasabah',
            'deviation_types' => 'jenis deviasi',
            'disbursement' => 'pembiayaan yang diajukan',
            'admin_fee_requested' => 'biaya administrasi yang diajukan',
            'product_id' => 'produk gadai',
            'collaterals.*.collateral_category_id' => 'kategori barang jaminan',
            'collaterals.*.description' => 'uraian barang jaminan',
            'collaterals.*.quantity' => 'jumlah barang',
            'collaterals.*.unit' => 'satuan barang',
            'collaterals.*.karat' => 'karatase',
            'collaterals.*.max_karat' => 'karatase maksimal',
            'collaterals.*.gross_weight' => 'berat kotor',
            'collaterals.*.net_weight' => 'berat bersih',
            'active_loans.*.disbursed_on' => 'tanggal pencairan pinjaman aktif',
            'active_loans.*.sbg_number' => 'nomor SBG pinjaman aktif',
            'active_loans.*.amount' => 'nominal pinjaman aktif',
        ]);

        // Kategori logam mulia (LM): karatase dan karat maksimal selalu 24, apa pun yang dikirim formulir.
        $preciousMetalIds = CollateralCategory::where('is_precious_metal', true)->pluck('id')->all();
        foreach ($data['collaterals'] as $index => $item) {
            if (in_array((int) $item['collateral_category_id'], $preciousMetalIds, true)) {
                $data['collaterals'][$index]['karat'] = CollateralCategory::PRECIOUS_METAL_KARAT;
                $data['collaterals'][$index]['max_karat'] = CollateralCategory::PRECIOUS_METAL_KARAT;
            }
        }

        $karatAboveMax = collect($data['collaterals'])
            ->filter(fn (array $item) => (int) $item['karat'] > (int) ($item['max_karat'] ?? config('smart.max_karat')))
            ->keys()
            ->mapWithKeys(fn (int|string $index) => ["collaterals.{$index}.karat" => 'Karat barang jaminan ke-'.((int) $index + 1).' tidak boleh melebihi karat maksimal.']);

        if ($karatAboveMax->isNotEmpty()) {
            throw ValidationException::withMessages($karatAboveMax->all());
        }

        // LTV dan rate yang tidak diisi (atau 0) memakai nilai normal di master deviasi.
        foreach (['ltv_requested', 'rate_requested'] as $field) {
            if ((float) ($data[$field] ?? 0) <= 0) {
                $data[$field] = null;
            }
        }

        // Isian deviasi yang tidak dicentang tidak disimpan (memakai nilai default/normal).
        $data['deviation_types'] = array_values(array_filter(array_map(fn (DeviationType $type) => $selected($type) ? $type->value : null, DeviationType::checklist())));
        foreach ([DeviationType::Ltv->value => 'ltv_requested', DeviationType::Rate->value => 'rate_requested', DeviationType::BiayaAdministrasi->value => 'admin_fee_requested'] as $type => $field) {
            if (! in_array($type, $data['deviation_types'], true)) {
                $data[$field] = null;
            }
        }
        if (! in_array(DeviationType::OneObligor->value, $data['deviation_types'], true)) {
            $data['active_loans'] = [];
        }

        $data['collaterals'] = array_values($data['collaterals']);
        $data['active_loans'] = array_values($data['active_loans'] ?? []);
        $data['reasons'] = array_values(array_filter($data['reasons'], fn (?string $reason) => filled($reason)));
        $data['branch_id'] = $data['branch_id'] ?? $branchIds->first();

        $this->ensureSelectionMatchesMaster($data, $submission?->company ?? Branch::with('company')->findOrFail($data['branch_id'])->company);

        return $data;
    }

    /**
     * Jenis deviasi yang dicentang harus sesuai hasil evaluasi master: yang dicentang benar-benar melewati batas normal,
     * dan setiap nilai yang melewati batas normal ikut dicentang.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    private function ensureSelectionMatchesMaster(array $data, Company $company): void
    {
        $evaluator = app(DeviationEvaluator::class);
        $number = fn (string $key) => isset($data[$key]) ? (float) $data[$key] : null;
        $activeLoansTotal = collect($data['active_loans'])->sum(fn (array $loan) => (float) $loan['amount']);

        $evaluation = $evaluator->evaluate(
            $company,
            (int) $data['product_id'],
            array_column($data['collaterals'], 'collateral_category_id'),
            $number('disbursement'),
            $number('ltv_requested'),
            $number('rate_requested'),
            $number('admin_fee_requested'),
            $activeLoansTotal > 0 ? $activeLoansTotal : null,
        );

        $problems = $evaluator->selectionProblems($data['deviation_types'], $evaluation);

        if ($problems !== []) {
            throw ValidationException::withMessages(['deviation_types' => $problems]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $user, Submission $submission): array
    {
        $currentCategoryIds = $submission->exists ? $submission->collaterals()->pluck('collateral_category_id')->all() : [];
        $branches = $submission->exists
            ? Branch::with('company')->whereKey($submission->branch_id)->get()
            : Branch::with('company')->whereIn('id', $user->draftingBranchIds())->orderBy('code')->get();

        return [
            'submission' => $submission,
            'products' => Product::where('is_active', true)->orWhere('id', $submission->product_id)->orderBy('code')->get(),
            'categories' => CollateralCategory::where('is_active', true)->orWhereIn('id', $currentCategoryIds)->orderBy('sort_order')->orderBy('id')->get(),
            'branches' => $branches,
            // STLE normal per cabang (mengikuti perusahaannya) untuk menghitung taksiran langsung di formulir.
            'stleByBranch' => $branches->mapWithKeys(fn (Branch $branch) => [$branch->id => $branch->company->currentStle()])->all(),
        ];
    }

    /**
     * STLE yang dipakai menghitung taksiran: STLE normal perusahaan dari Master STLE.
     *
     * @throws ValidationException
     */
    private function stleFor(Company $company): float
    {
        return $company->currentStle() ?? throw ValidationException::withMessages([
            'stle' => 'STLE '.$company->code.' belum diatur di Master STLE, sehingga taksiran tidak dapat dihitung. Hubungi Admin.',
        ]);
    }

    /**
     * Simpan ulang seluruh barang jaminan sesuai urutan di formulir dan hitung taksirannya:
     * taksiran barang = (karat / karat maksimal) x STLE x berat bersih; total taksiran = jumlah taksiran barang.
     *
     * @param  array<int, array{collateral_category_id: int|string, description: string, quantity: int|string, unit: string, karat: int|string, max_karat?: int|string|null, gross_weight: int|float|string, net_weight: int|float|string}>  $items
     */
    private function syncCollaterals(Submission $submission, array $items, float $stle): void
    {
        $submission->collaterals()->delete();
        $total = 0.0;

        foreach (array_values($items) as $index => $item) {
            $maxKarat = (int) ($item['max_karat'] ?? config('smart.max_karat')) ?: (int) config('smart.max_karat');
            $appraisal = SubmissionCollateral::appraise((int) $item['karat'], $maxKarat, $stle, (float) $item['net_weight']);
            $total += $appraisal;

            $submission->collaterals()->create([
                'collateral_category_id' => (int) $item['collateral_category_id'],
                'description' => $item['description'],
                'quantity' => (int) $item['quantity'],
                'unit' => trim($item['unit']),
                'karat' => (int) $item['karat'],
                'max_karat' => $maxKarat,
                'gross_weight' => $item['gross_weight'],
                'net_weight' => $item['net_weight'],
                'appraisal' => $appraisal,
                'sort_order' => $index + 1,
            ]);
        }

        $submission->update(['stle' => $stle, 'appraisal' => round($total, 2)]);
    }

    /**
     * Simpan ulang rincian pinjaman aktif nasabah sesuai urutan di formulir.
     *
     * @param  array<int, array{disbursed_on: string, sbg_number: string, amount: int|float|string}>  $items
     */
    private function syncActiveLoans(Submission $submission, array $items): void
    {
        $submission->activeLoans()->delete();

        foreach (array_values($items) as $index => $item) {
            $submission->activeLoans()->create([
                'disbursed_on' => $item['disbursed_on'],
                'sbg_number' => trim($item['sbg_number']),
                'amount' => $item['amount'],
                'sort_order' => $index + 1,
            ]);
        }
    }

    private function ensureCanCreate(User $user): void
    {
        abort_unless($user->canCreateSubmissions(), 403, 'Hanya user cabang atau penerima delegasi Kepala Cabang yang dapat membuat pengajuan.');
    }

    private function ensureCanView(User $user, Submission $submission): void
    {
        abort_unless(Submission::query()->visibleTo($user)->whereKey($submission->id)->exists(), 403, 'Anda tidak memiliki akses ke pengajuan ini.');
    }

    private function canEdit(User $user, Submission $submission): bool
    {
        return $user->canEditSubmission($submission);
    }

    private function canSubmit(User $user, Submission $submission): bool
    {
        return $user->canSubmitSubmission($submission);
    }
}
