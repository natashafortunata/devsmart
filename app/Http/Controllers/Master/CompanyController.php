<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(): View
    {
        return view('master.companies', ['companies' => Company::withCount(['branches', 'areas'])->orderBy('code')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Company::create($this->validated($request));

        return back()->with('success', 'Perusahaan ditambahkan.');
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company->update($this->validated($request, $company));

        return back()->with('success', 'Perusahaan diperbarui.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        abort_if($company->branches()->exists(), 422, 'Perusahaan masih memiliki cabang.');
        $company->delete();

        return back()->with('success', 'Perusahaan dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Company $company = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('companies')->ignore($company)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [], ['code' => 'kode', 'name' => 'nama', 'logo_color' => 'warna logo']);

        return $data + [
            'director_has_access' => $request->boolean('director_has_access'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
