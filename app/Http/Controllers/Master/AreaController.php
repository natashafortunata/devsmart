<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AreaController extends Controller
{
    public function index(Request $request): Response
    {
        $areas = Area::with('company')
            ->withCount('branches')
            ->when($request->query('company_id'), fn (Builder $query, string $companyId) => $query->where('company_id', $companyId))
            ->when($request->query('q'), fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->orderBy('code')->orderBy('name')
            ->paginate(25)->withQueryString();

        $managers = User::where('role', 'area_manager')->whereNotNull('area_id')->get()->groupBy('area_id');

        return Inertia::render('Master/Areas', [
            'areas' => $areas->through(fn (Area $area) => [
                'id' => $area->id,
                'code' => $area->code,
                'name' => $area->name,
                'companyId' => (string) $area->company_id,
                'company' => $area->company->code,
                'branchesCount' => $area->branches_count,
                'branchesUrl' => route('master.branches.index', ['area_id' => $area->id]),
                'managers' => ($managers[$area->id] ?? collect())->pluck('name')->implode(', ') ?: '-',
                'updateUrl' => route('master.areas.update', $area),
                'destroyUrl' => route('master.areas.destroy', $area),
            ]),
            'companies' => Company::ordered()->get()->map(fn (Company $company) => ['id' => (string) $company->id, 'label' => $company->code.' · '.$company->name])->all(),
            'filters' => ['company_id' => (string) $request->query('company_id', ''), 'q' => (string) $request->query('q', '')],
            'canEdit' => $request->user()->can('menu', ['area', 'edit']),
            'storeUrl' => route('master.areas.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Area::create($this->validated($request));

        return back()->with('success', 'Area ditambahkan.');
    }

    public function update(Request $request, Area $area): RedirectResponse
    {
        $area->update($this->validated($request, $area));

        return back()->with('success', 'Area diperbarui.');
    }

    public function destroy(Area $area): RedirectResponse
    {
        abort_if($area->branches()->exists(), 422, 'Area masih memiliki cabang. Pindahkan cabangnya terlebih dahulu.');
        abort_if(User::where('area_id', $area->id)->exists(), 422, 'Area masih dipakai oleh pengguna.');
        $area->delete();

        return back()->with('success', 'Area dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Area $area = null): array
    {
        return $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'code' => ['nullable', 'string', 'max:10', Rule::unique('areas')->ignore($area)],
            'name' => ['required', 'string', 'max:255'],
        ], [], ['company_id' => 'perusahaan', 'code' => 'kode area', 'name' => 'nama area']);
    }
}
