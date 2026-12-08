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
use App\Support\MenuCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Master Peranan: daftar jabatan approval (Master Jabatan) dan hak akses ubah master deviasi.
 */
class RoleController extends Controller
{
    public function index(): View
    {
        $positions = ApprovalPosition::orderBy('rank')->orderBy('id')->get();
        $usage = collect([LoanLimit::class, RateLimit::class, LtvLimit::class])
            ->flatMap(fn (string $model) => $model::query()->pluck('level'))
            ->countBy();

        return view('master.roles', [
            'positions' => $positions,
            'usage' => $usage,
            'approverRoles' => ApprovalPosition::approverRoleOptions(),
            'directorCompanies' => Company::where('is_active', true)->withCount('signingDirectors as directors_count')->ordered()->get(['id', 'code', 'director_has_access'])->partition(fn (Company $company) => $company->director_has_access),
            'menus' => MenuCatalog::MENUS,
            'roles' => MenuCatalog::configurableRoles(),
            'access' => collect(MenuCatalog::configurableRoles())->mapWithKeys(fn (Role $role) => [
                $role->value => collect(MenuCatalog::MENUS)->keys()->mapWithKeys(fn (string $menu) => [$menu => MenuPermission::accessFor($role, $menu)])->all(),
            ])->all(),
            'required' => collect(MenuCatalog::configurableRoles())->mapWithKeys(fn (Role $role) => [$role->value => MenuCatalog::requiredFor($role)])->all(),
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

        foreach (MenuCatalog::configurableRoles() as $role) {
            $required = MenuCatalog::requiredFor($role);

            foreach (MenuCatalog::MENUS as $menu => $config) {
                $level = $data['access'][$role->value][$menu] ?? MenuCatalog::NONE;

                if ($level !== MenuCatalog::NONE && ! in_array($level, $config['levels'], true)) {
                    $level = MenuCatalog::VIEW;
                }

                if (MenuCatalog::rank($required[$menu] ?? MenuCatalog::NONE) > MenuCatalog::rank($level)) {
                    $level = $required[$menu];
                }

                if ($level !== MenuCatalog::NONE) {
                    MenuPermission::create(['menu' => $menu, 'role' => $role->value, 'access' => $level]);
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
