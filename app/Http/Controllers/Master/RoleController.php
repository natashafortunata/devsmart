<?php

namespace App\Http\Controllers\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ApprovalPosition;
use App\Models\Company;
use App\Models\LoanLimit;
use App\Models\LtvLimit;
use App\Models\MenuPermission;
use App\Models\RateLimit;
use App\Models\RoleDefinition;
use App\Models\User;
use App\Support\MenuCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Peranan: daftar jabatan approval (Master Jabatan) dan hak akses ubah master deviasi.
 */
class RoleController extends Controller
{
    public function index(): Response
    {
        $positions = ApprovalPosition::orderBy('rank')->orderBy('id')->get();
        $usage = collect([LoanLimit::class, RateLimit::class, LtvLimit::class])
            ->flatMap(fn (string $model) => $model::query()->pluck('level'))
            ->countBy();

        $definitions = RoleDefinition::configurable();

        [$digitalDirectors, $wetDirectors] = Company::where('is_active', true)->withCount('signingDirectors as directors_count')->ordered()->get(['id', 'code', 'director_has_access'])->partition(fn (Company $company) => $company->director_has_access);
        $systemUserCounts = User::query()->whereNull('role_definition_id')->toBase()->selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role');
        $approverRoles = ApprovalPosition::approverRoleOptions();

        return Inertia::render('Master/Roles', [
            'positions' => $positions->map(fn (ApprovalPosition $position) => [
                'id' => $position->id,
                'name' => $position->name,
                'rank' => $position->rank,
                'roles' => $position->roles ?? [],
                'isActive' => (bool) $position->is_active,
                'isNormal' => $position->isNormal(),
                'summary' => $position->isNormal() ? 'Batas normal, tanpa approval' : 'Penyetuju: '.$position->roleEnums()->map->label()->implode(' & '),
                'usage' => $usage[$position->code] ?? 0,
                'updateUrl' => route('master.roles.positions.update', $position),
                'destroyUrl' => route('master.roles.positions.destroy', $position),
            ])->values()->all(),
            'approverRoles' => collect($approverRoles)->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all(),
            'directors' => [
                'digital' => $digitalDirectors->pluck('code')->implode(', '),
                'withoutAccount' => $digitalDirectors->where('directors_count', 0)->pluck('code')->implode(', '),
                'wet' => $wetDirectors->pluck('code')->implode(', '),
            ],
            'roleDefinitions' => RoleDefinition::query()->withCount(['users as custom_users_count'])->ordered()->get()->map(function (RoleDefinition $definition) use ($systemUserCounts) {
                $userCount = $definition->is_system ? ($systemUserCounts[$definition->code] ?? 0) : $definition->custom_users_count;

                return [
                    'id' => $definition->id,
                    'name' => $definition->name,
                    'isSystem' => (bool) $definition->is_system,
                    'baseRole' => $definition->base_role->value,
                    'detail' => implode(' · ', array_filter([
                        $definition->is_system && $definition->name !== $definition->base_role->defaultLabel() ? 'Nama bawaan: '.$definition->base_role->defaultLabel() : null,
                        $definition->is_system ? null : 'Mengikuti '.$definition->base_role->label(),
                        $definition->base_role->behaviorSummary(),
                        $userCount.' pengguna',
                    ])),
                    'userCount' => (int) $userCount,
                    'updateUrl' => route('master.roles.update', $definition),
                    'destroyUrl' => route('master.roles.destroy', $definition),
                ];
            })->all(),
            'baseRoles' => collect(self::baseRoleOptions())->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])->values()->all(),
            'menus' => collect(MenuCatalog::MENUS)->map(fn (array $menu, string $key) => ['key' => $key, 'label' => $menu['label'], 'group' => $menu['group'], 'canEdit' => in_array(MenuCatalog::EDIT, $menu['levels'], true)])->values()->all(),
            'adminLabel' => Role::Admin->label(),
            'roles' => $definitions->map(fn (RoleDefinition $definition) => [
                'code' => $definition->code,
                'name' => $definition->name,
                'isSystem' => (bool) $definition->is_system,
                'baseLabel' => $definition->base_role->label(),
                'behavior' => $definition->base_role->behaviorSummary(),
                'access' => collect(MenuCatalog::MENUS)->keys()->mapWithKeys(fn (string $menu) => [$menu => MenuPermission::accessFor($definition->base_role, $menu, $definition->code)])->all(),
                'required' => MenuCatalog::requiredFor($definition->base_role),
            ])->values()->all(),
            'permissionsUrl' => route('master.roles.permissions'),
            'storeRoleUrl' => route('master.roles.store'),
            'storePositionUrl' => route('master.roles.positions.store'),
        ]);
    }

    public function storePosition(Request $request): RedirectResponse
    {
        $data = $this->validatedPosition($request);
        $data['code'] = Str::slug($data['name'], '_');

        abort_if(ApprovalPosition::where('code', $data['code'])->exists(), 422, 'Jabatan dengan nama tersebut sudah ada.');

        ApprovalPosition::create($data);

        return back()->with('success', 'Jabatan ditambahkan dan dapat dipilih di Master Pinjaman, Sewa, dan LTV.');
    }

    public function updatePosition(Request $request, ApprovalPosition $position): RedirectResponse
    {
        $position->update($this->validatedPosition($request, $position));

        return back()->with('success', 'Jabatan diperbarui. Perubahan berlaku untuk pengajuan berikutnya.');
    }

    public function destroyPosition(ApprovalPosition $position): RedirectResponse
    {
        $used = collect([LoanLimit::class, RateLimit::class, LtvLimit::class])->contains(fn (string $model) => $model::where('level', $position->code)->exists());
        abort_if($used, 422, 'Jabatan masih dipakai di master deviasi. Nonaktifkan atau pindahkan barisnya terlebih dahulu.');

        $position->delete();

        return back()->with('success', 'Jabatan dihapus.');
    }

    /**
     * Menambah peran baru yang mengikuti peran dasar; hak akses menunya disalin dari peran dasar sebagai awal.
     */
    public function storeRole(Request $request): RedirectResponse
    {
        $data = $this->validatedRole($request);
        $baseCode = RoleDefinition::CUSTOM_CODE_PREFIX.Str::limit(Str::slug($data['name'], '_'), 40, '');
        $code = $baseCode;

        for ($suffix = 2; RoleDefinition::where('code', $code)->exists(); $suffix++) {
            $code = $baseCode.'_'.$suffix;
        }

        $definition = RoleDefinition::create(['code' => $code, 'name' => $data['name'], 'base_role' => $data['base_role'], 'is_system' => false]);

        MenuPermission::where('role', $data['base_role'])->get()
            ->each(fn (MenuPermission $permission) => MenuPermission::create(['menu' => $permission->menu, 'role' => $definition->code, 'access' => $permission->access]));

        return redirect()->route('master.roles.index', ['tab' => 'peran'])
            ->with('success', 'Peran "'.$definition->name.'" ditambahkan. Pilih peran ini di Master Pengguna, lalu sesuaikan hak akses menunya bila perlu.');
    }

    /**
     * Mengubah nama peran. Peran dasar hanya dapat diubah pada peran tambahan, dan ikut berlaku untuk penggunanya.
     */
    public function updateRole(Request $request, RoleDefinition $roleDefinition): RedirectResponse
    {
        $data = $this->validatedRole($request, $roleDefinition);

        $roleDefinition->update($roleDefinition->is_system ? ['name' => $data['name']] : $data);

        if (! $roleDefinition->is_system) {
            $roleDefinition->users()->where('role', '!=', $roleDefinition->base_role)->update(['role' => $roleDefinition->base_role]);
        }

        return redirect()->route('master.roles.index', ['tab' => 'peran'])->with('success', 'Peran "'.$roleDefinition->name.'" diperbarui.');
    }

    public function destroyRole(RoleDefinition $roleDefinition): RedirectResponse
    {
        abort_if($roleDefinition->is_system, 422, 'Peran bawaan tidak dapat dihapus; namanya saja yang dapat diubah.');
        abort_if($roleDefinition->users()->exists(), 422, 'Peran masih dipakai pengguna. Pindahkan penggunanya ke peran lain di Master Pengguna terlebih dahulu.');

        MenuPermission::where('role', $roleDefinition->code)->delete();
        $roleDefinition->delete();

        return redirect()->route('master.roles.index', ['tab' => 'peran'])->with('success', 'Peran "'.$roleDefinition->name.'" dihapus.');
    }

    /**
     * Peran bawaan yang dapat menjadi dasar peran baru (Admin tidak termasuk).
     *
     * @return array<string, string>
     */
    public static function baseRoleOptions(): array
    {
        return collect(Role::cases())
            ->reject(fn (Role $role) => $role === Role::Admin)
            ->mapWithKeys(fn (Role $role) => [$role->value => $role->label()])
            ->all();
    }

    /**
     * @return array{name: string, base_role?: string}
     */
    private function validatedRole(Request $request, ?RoleDefinition $definition = null): array
    {
        $needsBase = $definition === null || ! $definition->is_system;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', function (string $attribute, mixed $value, \Closure $fail) use ($definition): void {
                $taken = RoleDefinition::query()
                    ->whereRaw('lower(name) = ?', [Str::lower(trim((string) $value))])
                    ->when($definition, fn ($query) => $query->whereKeyNot($definition->getKey()))
                    ->exists();

                if ($taken) {
                    $fail('Nama peran sudah dipakai peran lain.');
                }
            }],
            'base_role' => [$needsBase ? 'required' : 'exclude', Rule::in(array_keys(self::baseRoleOptions()))],
        ], [], ['name' => 'nama peran', 'base_role' => 'peran dasar']);

        return array_filter(['name' => trim($data['name']), 'base_role' => $data['base_role'] ?? null], fn ($value) => $value !== null);
    }

    /**
     * Menyimpan tabel hak akses menu. Akses minimum untuk transaksi setiap peran selalu dipertahankan.
     */
    public function updatePermissions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'access' => ['required', 'array'],
            'access.*' => ['array'],
            'access.*.*' => [Rule::in([MenuCatalog::NONE, MenuCatalog::VIEW, MenuCatalog::EDIT])],
        ]);

        MenuPermission::query()->delete();

        foreach (RoleDefinition::configurable() as $definition) {
            $required = MenuCatalog::requiredFor($definition->base_role);

            foreach (MenuCatalog::MENUS as $menu => $config) {
                $level = $data['access'][$definition->code][$menu] ?? MenuCatalog::NONE;

                if ($level !== MenuCatalog::NONE && ! in_array($level, $config['levels'], true)) {
                    $level = MenuCatalog::VIEW;
                }

                if (MenuCatalog::rank($required[$menu] ?? MenuCatalog::NONE) > MenuCatalog::rank($level)) {
                    $level = $required[$menu];
                }

                if ($level !== MenuCatalog::NONE) {
                    MenuPermission::create(['menu' => $menu, 'role' => $definition->code, 'access' => $level]);
                }
            }
        }

        MenuPermission::forgetCache();

        return back()->with('success', 'Hak akses menu disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPosition(Request $request, ?ApprovalPosition $position = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', function (string $attribute, mixed $value, \Closure $fail): void {
                if (Str::slug((string) $value, '_') === 'direktur_pt') {
                    $fail('Direktur PT tidak perlu dibuat sebagai jabatan; sistem otomatis memasukkannya setelah Area Manager bila rute sampai Direktur Utama.');
                }
            }],
            'rank' => ['required', 'integer', 'min:0', 'max:20'],
            'roles' => ['nullable', 'array'],
            'roles.*' => [Rule::in(array_keys(ApprovalPosition::approverRoleOptions()))],
        ], [], ['name' => 'nama jabatan', 'rank' => 'urutan wewenang', 'roles' => 'penyetuju']);

        if ((int) $data['rank'] > ApprovalPosition::NORMAL_RANK && empty($data['roles'])) {
            abort(422, 'Jabatan dengan urutan di atas 0 wajib memiliki minimal satu penyetuju.');
        }

        return [
            'name' => $data['name'],
            'rank' => (int) $data['rank'],
            'roles' => (int) $data['rank'] === ApprovalPosition::NORMAL_RANK ? [] : array_values($data['roles'] ?? []),
            'is_active' => $request->boolean('is_active', $position === null),
        ];
    }
}
