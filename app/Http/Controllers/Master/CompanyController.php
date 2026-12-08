<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(): View
    {
        return view('master.companies', ['companies' => Company::withCount(['branches', 'areas'])->with('signingDirectors')->ordered()->get()]);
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
