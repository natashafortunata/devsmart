<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Produk Gadai: produk yang dapat dipilih di formulir pengajuan dan diatur batasnya
 * di Master Pinjaman serta Master Sewa.
 */
class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Master/Products', [
            'products' => Product::withCount(['loanLimits', 'rateLimits', 'submissions'])->orderBy('code')->get()->map(fn (Product $product) => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'usesHps' => (bool) $product->uses_hps,
                'isActive' => (bool) $product->is_active,
                'loanCount' => $product->loan_limits_count,
                'loanUrl' => route('master.deviation.index', 'pinjaman').'#grup-'.$product->id,
                'rateCount' => $product->rate_limits_count,
                'rateUrl' => route('master.deviation.index', 'sewa').'#grup-'.$product->id,
                'submissionsCount' => $product->submissions_count,
                'updateUrl' => route('master.products.update', $product),
                'destroyUrl' => route('master.products.destroy', $product),
            ])->all(),
            'canEdit' => $request->user()->can('menu', ['produk', 'edit']),
            'storeUrl' => route('master.products.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Product::create($this->validated($request) + ['is_active' => true]);

        return back()->with('success', 'Produk gadai ditambahkan. Lengkapi batasnya di Master Pinjaman dan Master Sewa.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Produk gadai diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        abort_if($product->submissions()->exists(), 422, 'Produk sudah dipakai pada pengajuan. Nonaktifkan saja agar tidak dapat dipilih lagi.');

        $product->loanLimits()->delete();
        $product->rateLimits()->delete();
        $product->delete();

        return back()->with('success', 'Produk gadai dihapus.');
    }

    /**
     * @return array{code: string, name: string, uses_hps: bool}
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);

        return $request->validate([
            'code' => ['required', 'alpha_num:ascii', 'max:20', Rule::unique('products')->ignore($product)],
            'name' => ['required', 'string', 'max:255'],
        ], [], ['code' => 'kode produk', 'name' => 'nama produk']) + ['uses_hps' => $request->boolean('uses_hps')];
    }
}
