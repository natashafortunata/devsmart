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
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(Request $request): View
    {
        $areas = Area::with('company')
            ->withCount('branches')
            ->when($request->query('company_id'), fn (Builder $query, string $companyId) => $query->where('company_id', $companyId))
            ->when($request->query('q'), fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->orderBy('company_id')->orderBy('code')->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('master.areas', [
            'areas' => $areas,
            'companies' => Company::orderBy('code')->get(),
            'managers' => User::where('role', 'area_manager')->whereNotNull('area_id')->get()->groupBy('area_id'),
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
