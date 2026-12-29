<?php

namespace App\Http\Controllers;

use App\Enums\AttachmentType;
use App\Enums\DeviationType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\ApprovalStep;
use App\Models\Branch;
use App\Models\CollateralCategory;
use App\Models\Company;
use App\Models\Delegation;
use App\Models\MarketPrice;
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
use App\Support\InertiaProps;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SubmissionController extends Controller
{
    public function __construct(private SubmissionWorkflow $workflow) {}

    public function index(Request $request): InertiaResponse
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

        return Inertia::render('Submissions/Index', [
            'submissions' => $submissions->through(fn (Submission $submission) => [
                'id' => $submission->id,
                'href' => route('submissions.show', $submission),
                'number' => $submission->number ?? 'Draf #'.$submission->id,
                'customer' => $submission->customer_name,
                'disbursement' => rupiah($submission->disbursement),
                'branch' => $submission->branch->name,
                'company' => $submission->company->code,
                'deviations' => $submission->deviationTypeEnums()->map->label()->values()->all(),
                'status' => InertiaProps::status($submission->status),
                'updated' => $submission->updated_at->diffForHumans(),
            ]),
            'status' => $status,
            'search' => (string) $request->query('q', ''),
            'total' => (int) $counts->sum(),
            'filters' => collect(SubmissionStatus::cases())->map(fn (SubmissionStatus $case) => [
                'value' => $case->value,
                'label' => $case->label(),
                'count' => (int) ($counts[$case->value] ?? 0),
            ])->all(),
            'canCreate' => $user->canCreateSubmissions(),
        ]);
    }

    public function create(Request $request): InertiaResponse
    {
        $this->ensureCanCreate($request->user());

        return Inertia::render('Submissions/Form', $this->formData($request->user(), new Submission([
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
        $stle = $this->stleFor($branch->company, Product::findOrFail($data['product_id']));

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
                new SubmissionNotification($submission, 'Draf baru dari '.$user->roleLabel(), $user->name.' membuat draf pengajuan untuk '.$submission->customer_name.'.', 'info'),
            );
        }

        return redirect()->route('submissions.show', $submission)->with('success', 'Draf tersimpan. Lengkapi lampiran wajib, lalu ajukan.');
    }

    public function show(Request $request, Submission $submission, ApprovalRouter $router, SignatureService $signatures): InertiaResponse
    {
        $this->ensureCanView($request->user(), $submission);

        $submission->load(['company', 'branch.area', 'product', 'collaterals.category', 'activeLoans', 'creator', 'submitter', 'attachments', 'steps.decider', 'steps.assignee', 'steps.signature', 'signatures', 'logs.user', 'sbgUpdater']);

        $user = $request->user();
        $submission->steps->each->setRelation('submission', $submission);
        $actionableStep = $submission->steps->first(fn ($step) => $router->canAct($user, $step));
        $evaluation = $this->workflow->evaluate($submission);
        $missing = $submission->status->isEditable() ? $this->workflow->missingRequirements($submission) : [];
        $qrCodes = $submission->signatures->mapWithKeys(fn ($signature) => [$signature->id => $signatures->qrDataUri($signatures->verificationUrl($signature))]);

        $canEdit = $this->canEdit($user, $submission);
        $deviation = fn (string $key, string $label, string $normal) => isset($evaluation['deviations'][$key]) ? $label.' · '.$evaluation['deviations'][$key]['level_label'] : $normal;
        $defaultLtv = $submission->ltv_normal !== null ? (float) $submission->ltv_normal : $evaluation['normals']['ltv'];
        $defaultMaxFinancing = $submission->appraisal !== null && $defaultLtv !== null ? round((float) $submission->appraisal * $defaultLtv / 100, 2) : null;
        $adminFeeNormal = $submission->admin_fee_normal ?? $evaluation['normals']['admin_fee'];
        $adminFeeNote = $submission->admin_fee_requested === null ? '(default)'
            : ($adminFeeNormal > 0 ? '('.number_format((float) $submission->admin_fee_requested / (float) $adminFeeNormal * 100, 0, ',', '.').'% dari normal)' : null);
        $submitterSignature = $submission->signatures->firstWhere('action', 'mengajukan');
        $stepLabels = [
            ApprovalStep::STATUS_APPROVED => ['bg-emerald-500 text-white', 'Disetujui'],
            ApprovalStep::STATUS_REJECTED => ['bg-rose-500 text-white', 'Ditolak'],
            ApprovalStep::STATUS_RETURNED => ['bg-orange-500 text-white', 'Dikembalikan'],
            ApprovalStep::STATUS_MANUAL => ['bg-gold-500 text-white', 'Tanda tangan basah'],
            ApprovalStep::STATUS_WAITING => ['bg-slate-200 text-slate-600', 'Menunggu'],
        ];
        $level = 0;
        $components = collect([
            ['Pembiayaan yang diajukan', 'maks. '.rupiah($evaluation['normals']['loan_limit']), rupiah($submission->disbursement), null, $deviation('limit', 'Deviasi Limit Transaksi', 'Dalam limit Kepala Cabang')],
            ['Total taksiran', '-', rupiah($submission->appraisal), null, 'Dihitung dari barang jaminan'],
            ['Maksimal Pembiayaan', rupiah($defaultMaxFinancing), rupiah($submission->maxFinancing($defaultLtv)), null, 'Total taksiran × '.persen($submission->financingLtv($defaultLtv)).' ('.($submission->ltv_requested === null ? 'default LTV' : 'LTV yang diajukan').')'],
            $submission->usesHps() ? null : ['STLE', rupiah($evaluation['normals']['stle']), rupiah($submission->stle), null, 'Deviasi STLE ditunda'],
            ['LTV', persen($submission->ltv_normal ?? $evaluation['normals']['ltv']), persen($submission->ltv_requested ?? $submission->ltv_normal ?? $evaluation['normals']['ltv']), $submission->ltv_requested === null ? '(default)' : null, $deviation('ltv', 'Deviasi LTV', 'Normal')],
            ['Rate sewa', persen($submission->rate_normal ?? $evaluation['normals']['rate']), persen($submission->rate_requested ?? $submission->rate_normal ?? $evaluation['normals']['rate']), $submission->rate_requested === null ? '(default)' : null, $deviation('rate', 'Deviasi Rate', 'Normal')],
            ['Biaya administrasi', rupiah($adminFeeNormal), rupiah($submission->admin_fee_requested ?? $adminFeeNormal), $adminFeeNote, $deviation('admin', 'Deviasi Biaya Administrasi', 'Normal')],
            $submission->activeLoans->isNotEmpty() ? ['Total pinjaman aktif nasabah', 'maks. '.rupiah($evaluation['normals']['one_obligor_limit']), rupiah($submission->activeLoansTotal()), '('.$submission->activeLoans->count().' SBG)', $deviation('one_obligor', 'Deviasi One Obligor', 'Normal'), true] : null,
        ])->filter()->map(fn (array $row) => [
            'label' => $row[0],
            'normal' => $row[1],
            'requested' => $row[2],
            'note' => $row[3],
            'remark' => $row[4],
            'linkToAttachments' => $row[5] ?? false,
        ])->values()->all();

        return Inertia::render('Submissions/Show', [
            'submission' => [
                'id' => $submission->id,
                'title' => $submission->number ?? 'Draf #'.$submission->id,
                'subtitle' => $submission->customer_name.' · '.$submission->branch->name.' ('.$submission->company->code.')',
                'status' => InertiaProps::status($submission->status),
                'isDraft' => $submission->status === SubmissionStatus::Draf,
                'isApproved' => $submission->status === SubmissionStatus::Disetujui,
                'isEditable' => $submission->status->isEditable(),
                'deviations' => $submission->deviationTypeEnums()->map->label()->values()->all(),
                'needsSbg' => $submission->needsSbg(),
                'needsWetSignatureUpload' => $submission->needsWetSignatureUpload(),
                'perihal' => $submission->perihal(),
                'createdBy' => $submission->creator->name,
                'createdAt' => tanggal($submission->created_at),
                'submittedAt' => $submission->submitted_at ? tanggal($submission->submitted_at) : null,
                'pdfUrl' => route('submissions.pdf', $submission),
                'finalPdfUrl' => $submission->status->isFinal() && $submission->final_pdf_path ? route('archive.download', $submission) : null,
                'editUrl' => route('submissions.edit', $submission),
                'submitUrl' => route('submissions.submit', $submission),
                'destroyUrl' => route('submissions.destroy', $submission),
                'details' => [
                    ['label' => 'Nasabah', 'value' => $submission->customer_name],
                    ['label' => 'Alamat', 'value' => $submission->customer_address ?: '-'],
                    ['label' => 'Jenis transaksi', 'value' => Submission::TRANSACTION_TYPES[$submission->transaction_type] ?? $submission->transaction_type],
                    ['label' => 'Produk gadai', 'value' => $submission->product?->name ?? '-'],
                    ['label' => 'Total OS nasabah', 'value' => rupiah($submission->total_outstanding)],
                    ['label' => 'Nomor SBG', 'value' => $submission->sbg_number ?: '-'],
                ],
                'collaterals' => $submission->collaterals->map(fn (SubmissionCollateral $item) => [
                    'id' => $item->id,
                    'description' => $item->description,
                    'quantity' => $item->quantityLabel(),
                    'category' => $item->category->name,
                    'karat' => $item->karatLabel(),
                    'weight' => $item->weightLabel(),
                    'hpsPrice' => $item->unit_price !== null ? rupiah($item->unit_price) : null,
                    'appraisal' => rupiah($item->appraisal),
                ])->values()->all(),
                'stle' => rupiah($submission->stle),
                'appraisalBasis' => $submission->usesHps() ? 'HPS (Master HPS) saat pengajuan' : 'STLE '.rupiah($submission->stle).' (Master STLE)',
                'appraisal' => rupiah($submission->appraisal),
                'components' => $components,
                'existingFacility' => $submission->isPerpanjangan() && $submission->existing_facility
                    ? collect(Submission::EXISTING_FACILITY_FIELDS)
                        ->reject(fn (string $label, string $key) => blank($submission->existing_facility[$key] ?? null))
                        ->map(fn (string $label, string $key) => ['label' => $label, 'value' => (string) $submission->existing_facility[$key]])
                        ->values()->all()
                    : [],
                'reasons' => array_values(array_filter($submission->reasons ?? [], fn ($reason) => $reason !== null)),
                'activeLoans' => $submission->activeLoans->map(fn ($loan) => [
                    'id' => $loan->id,
                    'date' => $loan->disbursed_on->translatedFormat('d F Y'),
                    'sbg' => $loan->sbg_number,
                    'amount' => rupiah($loan->amount),
                ])->values()->all(),
                'activeLoansTotal' => rupiah($submission->activeLoansTotal()),
                'oneObligorLimit' => rupiah($evaluation['normals']['one_obligor_limit']),
                'isOneObligor' => isset($evaluation['deviations']['one_obligor']),
                'attachmentCount' => $submission->attachments->count(),
                'attachmentGroups' => collect(AttachmentType::cases())
                    ->map(function (AttachmentType $type) use ($submission, $canEdit) {
                        $files = $submission->attachments->where('type', $type);
                        if (! $type->isRequired() && $files->isEmpty() && ! $canEdit) {
                            return null;
                        }

                        return [
                            'value' => $type->value,
                            'label' => $type->label(),
                            'required' => $type->isRequired(),
                            'isPhoto' => $type === AttachmentType::FotoJaminan,
                            'files' => $files->map(fn ($file) => [
                                'id' => $file->id,
                                'name' => $file->original_name,
                                'url' => route('attachments.show', $file),
                                'destroyUrl' => route('attachments.destroy', $file),
                            ])->values()->all(),
                        ];
                    })->filter()->values()->all(),
                'attachmentTypes' => collect(AttachmentType::cases())->map(fn (AttachmentType $type) => ['value' => $type->value, 'label' => $type->label()])->all(),
                'uploadUrl' => route('attachments.store', $submission),
                'maxFileBytes' => AttachmentController::MAX_FILE_KB * 1024,
                'maxRequestBytes' => AttachmentController::maxRequestBytes(),
                'signatures' => $submission->signatures->sortBy('signed_at')->map(fn ($signature) => [
                    'id' => $signature->id,
                    'name' => $signature->signer_name,
                    'position' => $signature->signer_position,
                    'action' => ucfirst($signature->action),
                    'signedAt' => tanggal($signature->signed_at),
                    'qr' => $qrCodes[$signature->id] ?? null,
                    'verifyUrl' => route('verify.show', $signature->verification_code),
                ])->values()->all(),
                'logs' => $submission->logs->map(fn ($log) => [
                    'id' => $log->id,
                    'label' => self::LOG_LABELS[$log->action] ?? $log->action,
                    'user' => $log->user?->name ?? 'Sistem',
                    'time' => tanggal($log->created_at),
                    'note' => $log->note,
                ])->values()->all(),
                'summary' => [
                    ['label' => 'Pembiayaan diajukan', 'value' => rupiah($submission->disbursement), 'strong' => true],
                    ['label' => 'Level tertinggi', 'value' => $submission->routePosition?->name ?? $evaluation['level_label'], 'strong' => true],
                    ['label' => 'Cabang', 'value' => $submission->branch->name],
                    ['label' => 'Area', 'value' => $submission->branch->area->name],
                ],
                'sbgNumber' => $submission->sbg_number,
                'sbgUpdatedBy' => $submission->sbgUpdater?->name,
                'sbgUpdatedAt' => $submission->sbg_updated_at ? tanggal($submission->sbg_updated_at) : null,
                'sbg' => InertiaProps::sbg($submission, false),
                'wetSignature' => $submission->requires_wet_signature && $submission->status === SubmissionStatus::Disetujui ? [
                    'companyCode' => $submission->company->code,
                    'downloadUrl' => $submission->wet_signature_path ? route('archive.wet-signature.download', $submission) : null,
                    'uploadedAt' => $submission->wet_signature_uploaded_at ? tanggal($submission->wet_signature_uploaded_at) : null,
                    'uploadUrl' => route('archive.wet-signature', $submission),
                ] : null,
            ],
            'route' => $submission->steps->isEmpty() ? null : [
                'submitter' => [
                    'name' => $submitterSignature?->signer_name ?? '-',
                    'signedAt' => tanggal($submitterSignature?->signed_at),
                ],
                'steps' => $submission->steps->groupBy('sequence')->flatMap(function ($steps) use (&$level, $submission, $stepLabels) {
                    $level++;

                    return $steps->map(function (ApprovalStep $step) use ($level, $submission, $stepLabels) {
                        [$style, $label] = $stepLabels[$step->status] ?? $stepLabels[ApprovalStep::STATUS_WAITING];
                        $isCurrent = $submission->current_sequence === $step->sequence && $step->status === ApprovalStep::STATUS_WAITING;

                        return [
                            'id' => $step->id,
                            'sheet' => $step->sheet,
                            'level' => $level,
                            'role' => $step->roleLabel(),
                            'official' => $step->officialName() ?? ($step->is_wet_signature ? 'Tanpa akses SMART' : '-'),
                            'decidedAt' => $step->decided_at ? tanggal($step->decided_at) : null,
                            'note' => $step->note,
                            'isWetSignature' => (bool) $step->is_wet_signature,
                            'isCurrent' => $isCurrent,
                            'badgeClass' => $isCurrent ? 'bg-amber-500 text-white' : $style,
                            'badge' => $isCurrent ? 'Posisi saat ini' : $label,
                        ];
                    });
                })->values()->all(),
            ],
            'actionableStep' => $actionableStep === null ? null : [
                'role' => $actionableStep->roleLabel(),
                'approveUrl' => route('approvals.approve', $actionableStep),
                'rejectUrl' => route('approvals.reject', $actionableStep),
                'returnUrl' => route('approvals.return', $actionableStep),
            ],
            'missing' => array_values($missing),
            'canEdit' => $canEdit,
            'canSubmit' => $this->canSubmit($user, $submission),
            'canUpdateSbg' => $submission->sbgEditableBy($user),
            'isTeller' => $user->role === Role::Teller,
            'isAdmin' => $user->isAdmin(),
            'signature' => InertiaProps::signature($user),
        ]);
    }

    /**
     * Label aktivitas pada tab Riwayat.
     *
     * @var array<string, string>
     */
    private const LOG_LABELS = [
        'draf_dibuat' => 'Draf dibuat', 'draf_diubah' => 'Draf diubah', 'diajukan' => 'Diajukan', 'diajukan_ulang' => 'Diajukan ulang',
        'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dikembalikan' => 'Dikembalikan untuk revisi', 'dibatalkan' => 'Dibatalkan',
        'selesai' => 'Selesai disetujui', 'arsip_diunduh' => 'Arsip diunduh', 'sbg_diperbarui' => 'Nomor SBG diperbarui',
        'tanda_tangan_basah_diunggah' => 'Scan tanda tangan basah diunggah',
        'pdf_dibuat_ulang' => 'PDF final dibuat ulang (format terbaru)',
    ];

    public function edit(Request $request, Submission $submission): InertiaResponse
    {
        abort_unless($this->canEdit($request->user(), $submission), 403, 'Pengajuan ini tidak dapat diubah.');

        return Inertia::render('Submissions/Form', $this->formData($request->user(), $submission));
    }

    public function update(Request $request, Submission $submission): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canEdit($user, $submission), 403, 'Pengajuan ini tidak dapat diubah.');

        $data = $this->validated($request, $user, $submission);
        $collaterals = Arr::pull($data, 'collaterals');
        $activeLoans = Arr::pull($data, 'active_loans');
        unset($data['branch_id']);
        $stle = $this->stleFor($submission->company, Product::findOrFail($data['product_id']));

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

        // Barang kategori HPS (Handphone/Laptop) cukup memilih barang dari Master HPS; uraian, karatase, dan berat hanya untuk emas.
        $hpsCategoryIds = CollateralCategory::whereNotNull('hps_type')->pluck('id')->map(fn (int $id) => $id)->all();
        $collateralRules = [];
        foreach (array_slice(array_keys((array) $request->input('collaterals', [])), 0, 50) as $index) {
            if (in_array((int) $request->input("collaterals.{$index}.collateral_category_id"), $hpsCategoryIds, true)) {
                $collateralRules["collaterals.{$index}.market_price_id"] = ['required', 'integer'];

                continue;
            }

            $collateralRules += [
                "collaterals.{$index}.description" => ['required', 'string', 'max:500'],
                "collaterals.{$index}.karat" => ['required', 'integer', 'min:1', 'max:'.config('smart.max_karat')],
                "collaterals.{$index}.max_karat" => ['nullable', 'integer', 'min:1', 'max:99'],
                "collaterals.{$index}.gross_weight" => ['required', 'numeric', 'min:0.01', 'max:99999', "gte:collaterals.{$index}.net_weight"],
                "collaterals.{$index}.net_weight" => ['required', 'numeric', 'min:0.01', 'max:99999'],
            ];
        }

        $data = $request->validate($collateralRules + [
            // Jenis deviasi yang diajukan (checklist); isian deviasi hanya wajib untuk jenis yang dicentang.
            'deviation_types' => ['required', 'array', 'min:1'],
            'deviation_types.*' => ['distinct', Rule::in(array_map(fn (DeviationType $type) => $type->value, DeviationType::checklist()))],
            'branch_id' => [$branchIds->count() > 1 && $request->isMethod('post') ? 'required' : 'nullable', Rule::in($branchIds->all())],
            'transaction_type' => ['required', Rule::in(array_keys(Submission::TRANSACTION_TYPES))],
            'product_id' => ['required', $activeOrCurrent('products', array_filter([$submission?->product_id]))],
            'collaterals' => ['required', 'array', 'min:1', 'max:20'],
            'collaterals.*.collateral_category_id' => ['required', $activeOrCurrent('collateral_categories', $currentCategoryIds)],
            'collaterals.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'collaterals.*.unit' => ['required', 'string', 'max:20'],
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
            // Minimal satu butir alasan berisi teks; butir kosong dibuang saat disimpan.
            'reasons' => ['required', 'array', 'min:1', function (string $attribute, mixed $value, Closure $fail): void {
                if (collect((array) $value)->filter(fn (mixed $reason) => is_string($reason) && trim($reason) !== '')->isEmpty()) {
                    $fail('Alasan pengajuan wajib diisi minimal satu butir.');
                }
            }],
            'reasons.*' => ['nullable', 'string', 'max:2000'],
        ], [
            'collaterals.required' => 'Isi minimal satu barang jaminan.',
            'collaterals.*.market_price_id.required' => 'Pilih barang dari Master HPS (merk, type, dan spesifikasi).',
            'collaterals.*.gross_weight.gte' => 'Berat kotor barang jaminan ke-:position tidak boleh lebih kecil dari berat bersih.',
            'deviation_types.required' => 'Pilih minimal satu jenis deviasi yang diajukan.',
            'ltv_requested.required' => 'LTV yang diminta wajib diisi karena Deviasi LTV dicentang.',
            'rate_requested.required' => 'Rate sewa yang diminta wajib diisi karena Deviasi Sewa (Rate) dicentang.',
            'admin_fee_requested.required' => 'Biaya administrasi yang diajukan wajib diisi karena Deviasi Biaya Administrasi dicentang.',
            'active_loans.required' => 'Rinci minimal satu pinjaman aktif nasabah karena Deviasi One Obligor dicentang.',
            'reasons.required' => 'Alasan pengajuan wajib diisi minimal satu butir.',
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
            'collaterals.*.market_price_id' => 'barang HPS',
            'active_loans.*.disbursed_on' => 'tanggal pencairan pinjaman aktif',
            'active_loans.*.sbg_number' => 'nomor SBG pinjaman aktif',
            'active_loans.*.amount' => 'nominal pinjaman aktif',
        ]);

        // Karat maksimal selalu 24 (tidak dapat diubah). Karatase dibatasi rentang kategori:
        // logam mulia tetap 24, perhiasan non produk Hartadinata 16-23 karat 16-24, di bawah 16 karat 6-16, lainnya 1-24.
        // Barang HPS: harga diambil dari baris HPS yang berlaku saat pengajuan (atau yang sudah tersimpan pada pengajuan ini).
        $data['branch_id'] = $data['branch_id'] ?? $branchIds->first();
        $company = $submission?->company ?? Branch::with('company')->findOrFail($data['branch_id'])->company;
        $currentPriceIds = $submission?->collaterals()->whereNotNull('market_price_id')->pluck('market_price_id')->all() ?? [];
        $categories = CollateralCategory::whereIn('id', collect($data['collaterals'])->pluck('collateral_category_id'))->get()->keyBy('id');
        $product = Product::find($data['product_id']);
        $collateralErrors = [];
        foreach ($data['collaterals'] as $index => $item) {
            $category = $categories->get((int) $item['collateral_category_id']);
            [$karatFrom, $karatTo] = $category?->karatRange() ?? [1, (int) config('smart.max_karat')];
            $data['collaterals'][$index]['max_karat'] = (int) config('smart.max_karat');

            // Produk menentukan dasar taksiran: produk HPS (Gadai Elektronik) hanya untuk kategori HPS, produk emas hanya untuk kategori non-HPS.
            if ($category !== null && $product !== null && $category->usesHps() !== (bool) $product->uses_hps) {
                $collateralErrors["collaterals.{$index}.collateral_category_id"] = $product->uses_hps
                    ? 'Produk '.$product->name.' memakai taksiran HPS: barang jaminan ke-'.($index + 1).' harus kategori Handphone atau Laptop (Master HPS).'
                    : 'Barang jaminan ke-'.($index + 1).' ('.$category->name.') ditaksir dari HPS sehingga hanya dapat diajukan dengan produk gadai elektronik.';

                continue;
            }

            if ($category?->usesHps()) {
                $price = MarketPrice::whereKey((int) $item['market_price_id'])->where('type', $category->hps_type)->forCompany($company)
                    ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereIn('id', $currentPriceIds))
                    ->first();

                if ($price === null) {
                    $collateralErrors["collaterals.{$index}.market_price_id"] = 'Harga HPS barang jaminan ke-'.($index + 1).' tidak tersedia atau sudah tidak berlaku. Pilih ulang dari HPS '.$category->hps_type->label().' terbaru.';

                    continue;
                }

                $data['collaterals'][$index] = [
                    'collateral_category_id' => $category->id,
                    'market_price_id' => $price->id,
                    'unit_price' => (float) $price->price,
                    'description' => $price->description(),
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'],
                    'karat' => null,
                    'max_karat' => (int) config('smart.max_karat'),
                    'gross_weight' => null,
                    'net_weight' => null,
                ];
            } elseif ($category?->is_precious_metal) {
                $data['collaterals'][$index]['karat'] = CollateralCategory::PRECIOUS_METAL_KARAT;
            } elseif ((int) $item['karat'] < $karatFrom || (int) $item['karat'] > $karatTo) {
                $collateralErrors["collaterals.{$index}.karat"] = 'Karatase barang jaminan ke-'.($index + 1)." untuk kategori ini harus {$karatFrom} sampai {$karatTo} karat.";
            }
        }

        if ($collateralErrors !== []) {
            throw ValidationException::withMessages($collateralErrors);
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

        $this->ensureSelectionMatchesMaster($data, $company);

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

        $isEdit = $submission->exists;
        $maxKarat = (int) config('smart.max_karat');
        $whole = fn ($value) => $value === null || $value === '' ? '' : (string) (int) round((float) $value);

        return [
            'isEdit' => $isEdit,
            'action' => $isEdit ? route('submissions.update', $submission) : route('submissions.store'),
            'cancelUrl' => $isEdit ? route('submissions.show', $submission) : route('submissions.index'),
            'evaluateUrl' => route('submissions.evaluate'),
            'initial' => [
                'branch_id' => (string) ($submission->branch_id ?? $branches->first()?->id ?? ''),
                'customer_name' => (string) $submission->customer_name,
                'customer_address' => (string) $submission->customer_address,
                'transaction_type' => $submission->transaction_type ?? 'gadai_baru',
                'product_id' => (string) ($submission->product_id ?? ''),
                'disbursement' => $whole($submission->disbursement),
                'total_outstanding' => $whole($submission->total_outstanding),
                'ltv_requested' => $submission->ltv_requested !== null ? (string) (float) $submission->ltv_requested : '',
                'rate_requested' => $submission->rate_requested !== null ? (string) (float) $submission->rate_requested : '',
                'admin_fee_requested' => $whole($submission->admin_fee_requested),
                'deviation_types' => array_values($submission->deviation_types ?? []),
                'reasons' => array_values($submission->reasons ?: ['']),
                'collaterals' => $isEdit ? $submission->collaterals->map(fn ($item) => [
                    'collateral_category_id' => (string) $item->collateral_category_id,
                    'market_price_id' => (string) ($item->market_price_id ?? ''),
                    'description' => $item->description,
                    'quantity' => $item->quantity ?: 1,
                    'unit' => $item->unit ?: 'pcs',
                    'karat' => $item->karat,
                    'max_karat' => $item->max_karat ?: $maxKarat,
                    'gross_weight' => $item->gross_weight !== null ? (float) $item->gross_weight : '',
                    'net_weight' => $item->net_weight !== null ? (float) $item->net_weight : '',
                ])->values()->all() : [],
                'active_loans' => $isEdit ? $submission->activeLoans->map(fn ($loan) => [
                    'disbursed_on' => $loan->disbursed_on?->format('Y-m-d'),
                    'sbg_number' => $loan->sbg_number,
                    'amount' => $whole($loan->amount),
                ])->values()->all() : [],
            ],
            'branches' => $branches->map(fn (Branch $branch) => ['id' => (string) $branch->id, 'name' => $branch->name])->all(),
            'showBranch' => $branches->count() > 1 || ! $user->role->isBranchUser(),
            'products' => Product::where('is_active', true)->orWhere('id', $submission->product_id)->orderBy('code')->get()
                ->map(fn (Product $product) => ['id' => (string) $product->id, 'name' => $product->name, 'usesHps' => (bool) $product->uses_hps])->all(),
            'categories' => CollateralCategory::where('is_active', true)->orWhereIn('id', $currentCategoryIds)->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (CollateralCategory $category) => ['id' => (string) $category->id, 'name' => $category->name, 'isPreciousMetal' => (bool) $category->is_precious_metal, 'karatRange' => $category->karatRange(), 'hpsType' => $category->hps_type?->value])->all(),
            'hpsPrices' => $this->hpsPrices($branches, $submission),
            // Kode PT per cabang: HPS bertanda NAMA PT tertentu hanya berlaku untuk cabang PT tersebut.
            'branchCompanies' => $branches->mapWithKeys(fn (Branch $branch) => [$branch->id => strtoupper($branch->company->code)])->all(),
            'units' => SubmissionCollateral::UNITS,
            'deviationChecklist' => collect(DeviationType::checklist())->map(fn (DeviationType $type) => [
                'value' => $type->value,
                'label' => $type->shortLabel(),
                'hint' => $type->hint(),
            ])->all(),
            'transactionTypes' => collect(Submission::TRANSACTION_TYPES)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all(),
            // STLE normal per cabang (mengikuti perusahaannya) untuk menghitung taksiran langsung di formulir.
            'stleByBranch' => $branches->mapWithKeys(fn (Branch $branch) => [$branch->id => $branch->company->currentStle()])->all(),
            'maxKarat' => $maxKarat,
            'preciousMetalKarat' => CollateralCategory::PRECIOUS_METAL_KARAT,
            'oneObligorLimit' => (int) config('smart.one_obligor_limit'),
            'today' => now()->toDateString(),
        ];
    }

    /**
     * Baris HPS yang dapat dipilih di formulir: HPS aktif untuk PT cabang yang tersedia, ditambah baris yang sudah
     * tersimpan pada pengajuan ini (tetap tampil walau HPS sudah diperbarui).
     *
     * @param  Collection<int, Branch>  $branches
     * @return array<int, array{id: string, type: string, scope: string, brand: string, name: string, spec: string, price: float}>
     */
    private function hpsPrices(Collection $branches, Submission $submission): array
    {
        if (! CollateralCategory::where('is_active', true)->whereNotNull('hps_type')->exists() && ! $submission->collaterals()->whereNotNull('market_price_id')->exists()) {
            return [];
        }

        $currentIds = $submission->exists ? $submission->collaterals()->whereNotNull('market_price_id')->pluck('market_price_id')->all() : [];
        $scopes = $branches->map(fn (Branch $branch) => strtoupper($branch->company->code))->push(MarketPrice::ALL_COMPANIES)->unique()->values()->all();

        return MarketPrice::where(fn (Builder $query) => $query->where(fn (Builder $active) => $active->where('is_active', true)->whereIn('company_scope', $scopes))->orWhereIn('id', $currentIds))
            ->orderBy('brand')->orderBy('model')->orderBy('id')->get()
            ->map(fn (MarketPrice $price) => [
                'id' => (string) $price->id,
                'type' => $price->type->value,
                'scope' => $price->company_scope,
                'brand' => $price->brand,
                'name' => trim($price->model.' '.($price->series ?? '')),
                'spec' => $price->specLabel() ?: '-',
                'price' => (float) $price->price,
            ])->all();
    }

    /**
     * STLE yang dipakai menghitung taksiran: STLE normal perusahaan dari Master STLE.
     * Produk bertanda HPS (Gadai Elektronik) tidak memakai STLE: taksirannya dari harga HPS, sehingga STLE dikosongkan.
     *
     * @throws ValidationException
     */
    private function stleFor(Company $company, Product $product): ?float
    {
        if ($product->uses_hps) {
            return null;
        }

        return $company->currentStle() ?? throw ValidationException::withMessages([
            'stle' => 'STLE '.$company->code.' belum diatur di Master STLE, sehingga taksiran tidak dapat dihitung. Hubungi Admin.',
        ]);
    }

    /**
     * Simpan ulang seluruh barang jaminan sesuai urutan di formulir dan hitung taksirannya:
     * taksiran barang = (karat / karat maksimal) x STLE x berat bersih; total taksiran = jumlah taksiran barang.
     * Barang HPS (Handphone/Laptop): taksiran = harga HPS saat pengajuan x jumlah.
     *
     * @param  array<int, array{collateral_category_id: int|string, market_price_id?: int|null, unit_price?: float|null, description: string, quantity: int|string, unit: string, karat: int|string|null, max_karat?: int|string|null, gross_weight: int|float|string|null, net_weight: int|float|string|null}>  $items
     */
    private function syncCollaterals(Submission $submission, array $items, ?float $stle): void
    {
        $submission->collaterals()->delete();
        $total = 0.0;

        foreach (array_values($items) as $index => $item) {
            $maxKarat = (int) ($item['max_karat'] ?? config('smart.max_karat')) ?: (int) config('smart.max_karat');
            $unitPrice = isset($item['unit_price']) ? (float) $item['unit_price'] : null;
            $appraisal = $unitPrice !== null
                ? round($unitPrice * (int) $item['quantity'], 2)
                : SubmissionCollateral::appraise((int) $item['karat'], $maxKarat, $stle, (float) $item['net_weight']);
            $total += $appraisal;

            $submission->collaterals()->create([
                'collateral_category_id' => (int) $item['collateral_category_id'],
                'market_price_id' => $item['market_price_id'] ?? null,
                'unit_price' => $unitPrice,
                'description' => $item['description'],
                'quantity' => (int) $item['quantity'],
                'unit' => trim($item['unit']),
                'karat' => $unitPrice !== null ? null : (int) $item['karat'],
                'max_karat' => $maxKarat,
                'gross_weight' => $item['gross_weight'] ?? null,
                'net_weight' => $item['net_weight'] ?? null,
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
