<?php

namespace App\Http\Controllers\Master;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ApprovalPosition;
use App\Models\LoanLimit;
use App\Models\LtvLimit;
use App\Models\MasterPermission;
use App\Models\RateLimit;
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
            'masters' => MasterPermission::MASTERS,
            'roles' => collect(Role::cases())->reject(fn (Role $role) => $role === Role::Admin),
            'permissions' => MasterPermission::all()->groupBy('master')->map->pluck('role'),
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

    public function updatePermissions(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => [Rule::enum(Role::class)],
        ]);

        MasterPermission::query()->delete();

        foreach ($data['permissions'] ?? [] as $master => $roles) {
            abort_unless(array_key_exists($master, MasterPermission::MASTERS), 422);

            foreach ($roles as $role) {
                MasterPermission::create(['master' => $master, 'role' => $role]);
            }
        }

        return back()->with('success', 'Hak akses ubah master deviasi disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPosition(Request $request, ?ApprovalPosition $position = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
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
