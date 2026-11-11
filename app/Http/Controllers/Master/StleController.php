<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\StleValue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StleController extends Controller
{
    public function index(): View
    {
        return view('master.stle', [
            'companies' => Company::with(['stleValues' => fn ($query) => $query->latest('effective_from')])->orderBy('code')->get(),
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
