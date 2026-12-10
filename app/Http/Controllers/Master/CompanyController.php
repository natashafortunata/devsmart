<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\InertiaProps;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Master/Companies', [
            'companies' => Company::withCount(['branches', 'areas'])->with('signingDirectors')->ordered()->get()->map(fn (Company $company) => InertiaProps::company($company) + [
                'erpCode' => $company->erp_code,
                'address' => $company->address,
                'areasCount' => $company->areas_count,
                'branchesCount' => $company->branches_count,
                'directorHasAccess' => (bool) $company->director_has_access,
                'directors' => $company->signingDirectors->map(fn ($director) => $director->name.' · '.($director->position ?: 'Direktur PT'))->all(),
                'updateUrl' => route('master.companies.update', $company),
            ])->all(),
            'canEdit' => $request->user()->can('menu', ['perusahaan', 'edit']),
            'storeUrl' => route('master.companies.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $company = Company::create($this->validated($request));
        $this->storeLogo($request, $company);

        return back()->with('success', 'Perusahaan ditambahkan.');
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $company->update($this->validated($request, $company));

        if ($request->boolean('remove_logo') && $company->logo_path) {
            Storage::disk('public')->delete($company->logo_path);
            $company->update(['logo_path' => null]);
        }

        $this->storeLogo($request, $company);

        return back()->with('success', 'Perusahaan diperbarui.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        abort_if($company->branches()->exists(), 422, 'Perusahaan masih memiliki cabang.');
        $company->delete();

        return back()->with('success', 'Perusahaan dihapus.');
    }

    /**
     * Logo perusahaan (PNG/JPG/JPEG) disimpan di disk public dan dipakai di aplikasi serta kop PDF.
     */
    private function storeLogo(Request $request, Company $company): void
    {
        if (! $request->hasFile('logo')) {
            return;
        }

        if ($company->logo_path) {
            Storage::disk('public')->delete($company->logo_path);
        }

        $company->update(['logo_path' => $request->file('logo')->store('logos', 'public')]);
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
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:5120'],
        ], [], ['code' => 'kode', 'name' => 'nama', 'logo_color' => 'warna logo', 'logo' => 'logo']);

        unset($data['logo']);

        return $data + [
            'director_has_access' => $request->boolean('director_has_access'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
