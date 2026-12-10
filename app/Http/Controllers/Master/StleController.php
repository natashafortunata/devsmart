<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\StleValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StleController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Master/Stle', [
            'companies' => Company::with(['stleValues' => fn ($query) => $query->latest('effective_from')])->ordered()->get()->map(fn (Company $company) => [
                'id' => $company->id,
                'code' => $company->code,
                'name' => $company->name,
                'current' => rupiah($company->currentStle()),
                'values' => $company->stleValues->map(fn (StleValue $stle) => [
                    'id' => $stle->id,
                    'value' => rupiah($stle->value),
                    'from' => $stle->effective_from->format('d-m-Y'),
                    'destroyUrl' => route('master.stle.destroy', $stle),
                ])->all(),
            ])->all(),
            'today' => now()->toDateString(),
            'canEdit' => $request->user()->can('menu', ['stle', 'edit']),
            'storeUrl' => route('master.stle.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        StleValue::create($request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'value' => ['required', 'numeric', 'min:1'],
            'effective_from' => ['required', 'date'],
        ], [], ['value' => 'STLE normal', 'effective_from' => 'tanggal berlaku']));

        return back()->with('success', 'STLE normal ditambahkan.');
    }

    public function destroy(StleValue $stle): RedirectResponse
    {
        $stle->delete();

        return back()->with('success', 'STLE dihapus.');
    }
}
