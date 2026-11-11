<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(): View
    {
        return view('master.branches', [
            'companies' => Company::with(['areas.branches'])->orderBy('code')->get(),
        ]);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        Area::create($request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'name' => ['required', 'string', 'max:255'],
        ], [], ['name' => 'nama area']));

        return back()->with('success', 'Area ditambahkan.');
    }

    public function destroyArea(Area $area): RedirectResponse
    {
        abort_if($area->branches()->exists(), 422, 'Area masih memiliki cabang.');
        $area->delete();

        return back()->with('success', 'Area dihapus.');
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
        ], [], ['code' => 'kode cabang', 'name' => 'nama cabang']);

        $data['code'] = strtoupper($data['code']);
        $data['company_id'] = Area::findOrFail($data['area_id'])->company_id;

        return $data;
    }
}
