<?php

namespace App\Http\Controllers;

use App\Enums\AttachmentType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Branch;
use App\Models\CollateralCategory;
use App\Models\Product;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionNotification;
use App\Services\ApprovalRouter;
use App\Services\DeviationEvaluator;
use App\Services\SignatureService;
use App\Services\SubmissionPdf;
use App\Services\SubmissionWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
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
        $branch = Branch::findOrFail($data['branch_id']);

        $submission = Submission::create($data + [
            'company_id' => $branch->company_id,
            'created_by' => $user->id,
            'status' => SubmissionStatus::Draf,
            'deviation_types' => [],
        ]);

        $this->workflow->log($submission, $user, 'draf_dibuat');

        if ($user->role === Role::Teller) {
            Notification::send(
                User::where('branch_id', $branch->id)->where('role', Role::KepalaCabang)->where('is_active', true)->get(),
                new SubmissionNotification($submission, 'Draf baru dari Teller', $user->name.' membuat draf pengajuan untuk '.$submission->customer_name.'.', 'info'),
            );
        }

        return redirect()->route('submissions.show', $submission)->with('success', 'Draf tersimpan. Lengkapi lampiran wajib, lalu ajukan.');
    }

    public function show(Request $request, Submission $submission, ApprovalRouter $router, SignatureService $signatures): View
    {
        $this->ensureCanView($request->user(), $submission);

        $submission->load(['company', 'branch.area', 'product', 'category', 'creator', 'submitter', 'attachments', 'steps.decider', 'steps.signature', 'signatures', 'logs.user', 'sbgUpdater']);

        $user = $request->user();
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

        $data = $this->validated($request, $user);
        unset($data['branch_id']);
        $submission->update($data);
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
        abort_unless($this->canSubmit($user, $submission), 403, 'Hanya Kepala Cabang yang dapat mengajukan dan menandatangani.');

        $request->validate([
            'password' => ['required', 'string'],
            'signature_data' => ['nullable', 'string', 'required_without:signature_file'],
            'signature_file' => ['nullable', 'image', 'max:2048', 'required_without:signature_data'],
        ], ['signature_data.required_without' => 'Gambar atau unggah tanda tangan terlebih dahulu.', 'signature_file.required_without' => 'Gambar atau unggah tanda tangan terlebih dahulu.']);

        $this->workflow->submit($submission->load(['company', 'branch', 'attachments']), $user, (string) $request->input('password'), $request->input('signature_data'), $request->file('signature_file'));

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
            $request->integer('collateral_category_id') ?: null,
            $number('disbursement'),
            $number('ltv_requested'),
            $number('rate_requested'),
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
    private function validated(Request $request, User $user): array
    {
        $facilityRules = collect(Submission::EXISTING_FACILITY_FIELDS)->keys()->mapWithKeys(fn (string $key) => ["existing_facility.{$key}" => ['nullable', 'string', 'max:255']])->all();

        $data = $request->validate([
            'branch_id' => [$user->role === Role::AreaManager && $request->isMethod('post') ? 'required' : 'nullable', Rule::exists('branches', 'id')->where('area_id', $user->area_id)],
            'transaction_type' => ['required', Rule::in(array_keys(Submission::TRANSACTION_TYPES))],
            'product_id' => ['required', 'exists:products,id'],
            'collateral_category_id' => ['required', 'exists:collateral_categories,id'],
            'karat' => ['nullable', 'integer', 'between:1,24'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'collateral_description' => ['required', 'string', 'max:500'],
            'disbursement' => ['required', 'numeric', 'min:0'],
            'total_outstanding' => ['nullable', 'numeric', 'min:0'],
            'appraisal' => ['nullable', 'numeric', 'min:0'],
            'stle' => ['nullable', 'numeric', 'min:0'],
            'ltv_requested' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'rate_requested' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'reasons' => ['required', 'array', 'min:1'],
            'reasons.*' => ['nullable', 'string', 'max:2000'],
        ] + $facilityRules, [], [
            'customer_name' => 'nama nasabah',
            'collateral_description' => 'barang jaminan',
            'disbursement' => 'pencairan / UP',
            'product_id' => 'produk gadai',
            'collateral_category_id' => 'kategori barang jaminan',
        ]);

        $data['reasons'] = array_values(array_filter($data['reasons'], fn (?string $reason) => filled($reason)));
        $data['existing_facility'] = $data['transaction_type'] === 'perpanjangan' ? array_filter($data['existing_facility'] ?? [], 'filled') : null;
        $data['branch_id'] = $user->role === Role::AreaManager ? ($data['branch_id'] ?? null) : $user->branch_id;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $user, Submission $submission): array
    {
        return [
            'submission' => $submission,
            'products' => Product::orderBy('id')->get(),
            'categories' => CollateralCategory::orderBy('sort_order')->get(),
            'branches' => $user->role === Role::AreaManager ? Branch::where('area_id', $user->area_id)->orderBy('code')->get() : collect([$user->branch])->filter(),
        ];
    }

    private function ensureCanCreate(User $user): void
    {
        abort_unless($user->role->isBranchUser() || $user->role === Role::AreaManager, 403, 'Hanya user cabang (atau Area Manager saat Kepala Cabang berhalangan) yang dapat membuat pengajuan.');
    }

    private function ensureCanView(User $user, Submission $submission): void
    {
        abort_unless(Submission::query()->visibleTo($user)->whereKey($submission->id)->exists(), 403, 'Anda tidak memiliki akses ke pengajuan ini.');
    }

    private function canEdit(User $user, Submission $submission): bool
    {
        if (! $submission->status->isEditable()) {
            return false;
        }

        return match ($user->role) {
            Role::Teller, Role::KepalaCabang => $user->branch_id === $submission->branch_id,
            Role::AreaManager => $submission->created_by === $user->id,
            default => false,
        };
    }

    private function canSubmit(User $user, Submission $submission): bool
    {
        if (! $submission->status->isEditable()) {
            return false;
        }

        return match ($user->role) {
            Role::KepalaCabang => $user->branch_id === $submission->branch_id,
            Role::AreaManager => $submission->created_by === $user->id,
            default => false,
        };
    }
}
