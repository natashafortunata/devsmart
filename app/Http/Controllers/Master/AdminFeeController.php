<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\AdminFee;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Master Biaya Administrasi (SE 018/PT. GHA-DIR/IV/2026): biaya administrasi per golongan uang pinjaman.
 * Nilainya tampil otomatis di formulir pengajuan; biaya yang diajukan di bawahnya menjadi Deviasi Biaya Administrasi.
 */
class AdminFeeController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Company::ordered()->get();
        $company = $companies->firstWhere('id', $request->integer('company_id')) ?? $companies->first();

        return view('master.admin-fees', [
            'companies' => $companies,
            'company' => $company,
            'products' => Product::orderBy('code')->get(),
            'fees' => AdminFee::where('company_id', $company?->id)->orderBy('min_amount')->get()->groupBy('product_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        AdminFee::create($this->validated($request));

        return back()->with('success', 'Golongan biaya administrasi ditambahkan.');
    }

    public function update(Request $request, AdminFee $adminFee): RedirectResponse
    {
        $adminFee->update($this->validated($request, $adminFee));

        return back()->with('success', 'Golongan biaya administrasi diperbarui.');
    }

    public function destroy(AdminFee $adminFee): RedirectResponse
    {
        $adminFee->delete();

        return back()->with('success', 'Golongan biaya administrasi dihapus.');
    }

    /**
     * @return array{company_id: int, product_id: int, min_amount: int|float, max_amount: int|float|null, fee: int|float}
     *
     * @throws ValidationException
     */
    private function validated(Request $request, ?AdminFee $current = null): array
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'product_id' => ['required', 'exists:products,id'],
            'min_amount' => ['required', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'gte:min_amount'],
            'fee' => ['required', 'numeric', 'min:0'],
        ], [], ['min_amount' => 'uang pinjaman dari', 'max_amount' => 'uang pinjaman sampai', 'fee' => 'biaya administrasi']);

        // Rentang golongan tidak boleh tumpang tindih dalam perusahaan dan produk yang sama.
        $max = $data['max_amount'] ?? PHP_FLOAT_MAX;
        $overlaps = AdminFee::where('company_id', $data['company_id'])
            ->where('product_id', $data['product_id'])
            ->when($current, fn ($query) => $query->whereKeyNot($current->id))
            ->get()
            ->contains(fn (AdminFee $fee) => (float) $fee->min_amount <= $max && ($fee->max_amount === null || (float) $fee->max_amount >= (float) $data['min_amount']));

        if ($overlaps) {
            throw ValidationException::withMessages(['min_amount' => 'Rentang uang pinjaman bertumpang tindih dengan golongan lain.']);
        }

        return $data;
    }
}
