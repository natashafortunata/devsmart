<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CollateralCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Master Kategori Barang Jaminan: kategori yang dapat dipilih untuk setiap barang jaminan
 * dan diatur batas LTV-nya di Master LTV.
 */
class CollateralCategoryController extends Controller
{
    public function index(): View
    {
        return view('master.categories', [
            'categories' => CollateralCategory::withCount(['ltvLimits', 'submissionCollaterals'])->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CollateralCategory::create($this->validated($request) + ['is_active' => true]);

        return back()->with('success', 'Kategori barang jaminan ditambahkan. Lengkapi batasnya di Master LTV.');
    }

    public function update(Request $request, CollateralCategory $category): RedirectResponse
    {
        $category->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Kategori barang jaminan diperbarui.');
    }

    public function destroy(CollateralCategory $category): RedirectResponse
    {
        abort_if($category->submissionCollaterals()->exists(), 422, 'Kategori sudah dipakai pada pengajuan. Nonaktifkan saja agar tidak dapat dipilih lagi.');

        $category->ltvLimits()->delete();
        $category->delete();

        return back()->with('success', 'Kategori barang jaminan dihapus.');
    }

    /**
     * Karat diisi untuk setiap barang (dipakai rumus taksiran), kecuali kategori logam mulia yang karatasenya tetap 24 karat.
     *
     * @return array{name: string, sort_order: int, is_precious_metal: bool}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
        ], [], ['name' => 'nama kategori', 'sort_order' => 'nomor urut']) + ['is_precious_metal' => $request->boolean('is_precious_metal')];
    }
}
