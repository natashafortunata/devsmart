<?php

namespace App\Http\Controllers\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\RoleDefinition;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Services\SignatureService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::with(['company', 'area', 'branch', 'roleDefinition'])
            ->when($request->query('q'), fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', "%{$term}%")->orWhere('username', 'like', "%{$term}%")))
            ->when(RoleDefinition::firstWhere('code', (string) $request->query('role')), fn (Builder $query, RoleDefinition $definition) => $definition->is_system
                ? $query->where('role', $definition->base_role)->whereNull('role_definition_id')
                : $query->where('role_definition_id', $definition->id))
            ->orderBy('role')->orderBy('name')
            ->paginate(20)->withQueryString();

        // Formulir tambah/ubah tidak ikut dirender per baris; dimuat saat dibuka (create/edit) agar halaman ringan.
        return Inertia::render('Master/Users', [
            'users' => $users->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'role' => $user->roleLabel(),
                'position' => $user->position.($user->is_alternate ? ' · pejabat alternatif' : ''),
                'secondary' => $user->secondary_role ? ['position' => $user->secondaryPositionLabel(), 'role' => $user->secondary_role->label()] : null,
                'scope' => ($user->company?->code ?? 'Holding').($user->area ? ' · '.$user->area->name : '').($user->branch ? ' · '.$user->branch->name : ''),
                'isLocked' => $user->isLocked(),
                'isActive' => (bool) $user->is_active,
                'hasSignature' => $user->hasStoredSignature(),
                'editUrl' => route('master.users.edit', $user),
                'unlockUrl' => route('master.users.unlock', $user),
            ]),
            'roles' => collect(RoleDefinition::options())->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all(),
            'filters' => ['q' => (string) $request->query('q', ''), 'role' => (string) $request->query('role', '')],
            'canEdit' => $request->user()->can('menu', ['pengguna', 'edit']),
            'createUrl' => route('master.users.create'),
        ]);
    }

    public function create(): JsonResponse
    {
        return response()->json($this->formData(null));
    }

    public function edit(User $user): JsonResponse
    {
        return response()->json($this->formData($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?User $user): array
    {
        $options = fn (array $items) => collect($items)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all();

        return [
            'action' => $user ? route('master.users.update', $user) : route('master.users.store'),
            'user' => $user === null ? null : [
                'name' => $user->name,
                'position' => (string) $user->position,
                'username' => $user->username,
                'role' => $user->roleCode() ?? '',
                'company_id' => (string) ($user->company_id ?? ''),
                'area_id' => (string) ($user->area_id ?? ''),
                'branch_id' => (string) ($user->branch_id ?? ''),
                'signing_order' => $user->signing_order === null ? '' : (string) $user->signing_order,
                'is_alternate' => (bool) $user->is_alternate,
                'is_active' => (bool) $user->is_active,
                'secondary_role' => $user->secondary_role?->value ?? '',
                'secondary_position' => (string) $user->secondary_position,
            ],
            'signatureImage' => $user ? app(SignatureService::class)->userSignatureDataUri($user) : null,
            'roles' => $options(RoleDefinition::options()),
            'secondaryRoles' => $options(self::secondaryRoleOptions()),
            'companies' => Company::ordered()->get()->map(fn (Company $company) => ['id' => (string) $company->id, 'label' => $company->code.' · '.$company->name])->all(),
            'areas' => Area::with('company')->orderBy('code')->get()->map(fn (Area $area) => ['id' => (string) $area->id, 'companyId' => (string) $area->company_id, 'label' => $area->company->code.' · '.$area->name])->all(),
            'branches' => Branch::orderBy('code')->get(['id', 'code', 'name', 'area_id', 'company_id'])
                ->map(fn (Branch $branch) => ['id' => (string) $branch->id, 'areaId' => (string) $branch->area_id, 'companyId' => (string) $branch->company_id, 'label' => $branch->code.' · '.$branch->name])->all(),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        // Kata sandi dari Admin adalah kata sandi sementara: wajib diganti pengguna pada login pertama.
        $user = User::create($this->validated($request) + ['is_active' => true, 'must_change_password' => true]);
        $this->storeSignature($request, $user);

        return back()->with('success', 'Pengguna ditambahkan. Pengguna wajib mengganti kata sandi sementara saat login pertama.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        $passwordReset = filled($data['password'] ?? null);

        if ($passwordReset) {
            $data['must_change_password'] = ! $user->is($request->user());
        } else {
            unset($data['password']);
        }

        $user->update($data + ['is_active' => $request->boolean('is_active')]);
        $this->storeSignature($request, $user);

        if ($passwordReset) {
            $user->notify(new PasswordChangedNotification(byAdmin: ! $user->is($request->user()), ipAddress: $request->ip()));
        }

        return back()->with('success', $passwordReset && ! $user->is($request->user())
            ? 'Pengguna diperbarui. Kata sandi direset; pengguna wajib menggantinya saat login berikutnya.'
            : 'Pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Anda tidak dapat menonaktifkan akun sendiri.');
        $user->update(['is_active' => false]);

        return back()->with('success', 'Pengguna dinonaktifkan.');
    }

    /**
     * Admin dapat mengunggah tanda tangan tersimpan atas nama pengguna.
     */
    private function storeSignature(Request $request, User $user): void
    {
        if ($request->hasFile('signature_file')) {
            app(SignatureService::class)->storeUserSignature($user, $request->file('signature_file'));
        }
    }

    public function unlock(User $user): RedirectResponse
    {
        $user->forceFill(['locked_at' => null, 'failed_attempts' => 0])->save();

        return back()->with('success', 'Akun '.$user->name.' sudah diaktifkan kembali.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]+$/', 'max:50', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::exists('role_definitions', 'code')],
            'position' => ['nullable', 'string', 'max:255'],
            'secondary_role' => ['nullable', Rule::in(array_keys(self::secondaryRoleOptions()))],
            'secondary_position' => ['nullable', 'string', 'max:255'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'area_id' => ['nullable', 'exists:areas,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'signing_order' => ['nullable', 'integer', 'min:1', 'max:99'],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
            'signature_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:'.SignatureService::MAX_UPLOAD_KB],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, tanda hubung, dan garis bawah.',
        ], ['name' => 'nama', 'role' => 'peran', 'position' => 'jabatan', 'secondary_role' => 'jabatan tambahan', 'secondary_position' => 'nama jabatan tambahan', 'password' => 'kata sandi', 'signature_file' => 'gambar tanda tangan', 'signing_order' => 'urutan tanda tangan Direksi']);

        unset($data['signature_file']);

        // Peran tambahan disimpan sebagai peran dasarnya (kolom "role") beserta tautan ke peran tambahan tersebut.
        $definition = RoleDefinition::where('code', $data['role'])->firstOrFail();
        $data['role'] = $definition->base_role->value;
        $data['role_definition_id'] = $definition->is_system ? null : $definition->id;

        if (filled($data['secondary_role'] ?? null) && $data['secondary_role'] === $data['role']) {
            throw ValidationException::withMessages(['secondary_role' => 'Jabatan tambahan harus berbeda dari peran utama.']);
        }

        // Urutan tanda tangan hanya berlaku untuk Direksi PT.
        if ($data['role'] !== Role::DirekturPt->value) {
            $data['signing_order'] = null;
        }

        if (blank($data['secondary_role'] ?? null)) {
            $data['secondary_role'] = null;
            $data['secondary_position'] = null;
        }

        if (filled($data['branch_id'] ?? null)) {
            $branch = Branch::find($data['branch_id']);
            $data['company_id'] = $branch->company_id;
            $data['area_id'] = $branch->area_id;
        } elseif (filled($data['area_id'] ?? null)) {
            $data['company_id'] = Area::find($data['area_id'])->company_id;
        }

        return $data + ['is_alternate' => Role::from($data['role'])->isAlwaysAlternate() || $request->boolean('is_alternate')];
    }

    /**
     * Peran yang dapat dirangkap sebagai jabatan tambahan (selalu pejabat alternatif, menyetujui lewat delegasi).
     *
     * @return array<string, string>
     */
    public static function secondaryRoleOptions(): array
    {
        return collect(Role::cases())
            ->filter(fn (Role $role) => $role->isApprover())
            ->mapWithKeys(fn (Role $role) => [$role->value => $role->label()])
            ->all();
    }
}
