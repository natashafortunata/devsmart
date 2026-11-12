<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $branches = Branch::with(['company', 'area'])
            ->when($request->query('company_id'), fn (Builder $query, string $companyId) => $query->where('company_id', $companyId))
            ->when($request->query('area_id'), fn (Builder $query, string $areaId) => $query->where('area_id', $areaId))
            ->when($request->query('q'), fn (Builder $query, string $term) => $query->where(fn (Builder $inner) => $inner
                ->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%")))
            ->orderBy('code')
            ->paginate(25)->withQueryString();

        return view('master.branches', [
            'branches' => $branches,
            'companies' => Company::orderBy('code')->get(),
            'areas' => Area::with('company')->orderBy('company_id')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Branch::create($this->validated($request));

        return back()->with('success', 'Cabang ditambahkan.');
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $branch->update($this->validated($request, $branch));

        return back()->with('success', 'Cabang diperbarui.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        abort_if(Submission::where('branch_id', $branch->id)->exists(), 422, 'Cabang sudah memiliki pengajuan dan tidak dapat dihapus.');
        abort_if(User::where('branch_id', $branch->id)->exists(), 422, 'Cabang masih dipakai oleh pengguna.');
        $branch->delete();

        return back()->with('success', 'Cabang dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Branch $branch = null): array
    {
        $data = $request->validate([
            'area_id' => ['required', 'exists:areas,id'],
            'code' => ['required', 'alpha_num', 'max:10', Rule::unique('branches')->ignore($branch)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [], ['area_id' => 'area', 'code' => 'kode cabang', 'name' => 'nama cabang']);

        $data['code'] = strtoupper($data['code']);
        $data['company_id'] = Area::findOrFail($data['area_id'])->company_id;

        return $data;
    }
}
