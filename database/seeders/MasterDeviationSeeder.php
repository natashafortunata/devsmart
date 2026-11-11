<?php

namespace Database\Seeders;

use App\Enums\ApprovalLevel;
use App\Models\CollateralCategory;
use App\Models\Company;
use App\Models\LoanLimit;
use App\Models\LtvLimit;
use App\Models\Product;
use App\Models\RateLimit;
use App\Models\StleValue;
use Illuminate\Database\Seeder;

/**
 * Master Pinjaman, Master Sewa, Master LTV, dan Master STLE (bagian 5.2 dokumen analisis).
 * Nilai yang sama dipakai untuk semua perusahaan; Admin dapat mengubahnya per perusahaan.
 */
class MasterDeviationSeeder extends Seeder
{
    public function run(): void
    {
        $products = Product::pluck('id', 'code');
        $categories = CollateralCategory::orderBy('sort_order')->pluck('id')->values();

        $regularLoan = [
            [ApprovalLevel::KepalaCabang, 0, 25_000_000],
            [ApprovalLevel::AreaManager, 25_000_001, 75_000_000],
            [ApprovalLevel::Gm, 75_000_001, 150_000_000],
            [ApprovalLevel::DirekturUtama, 150_000_001, 250_000_000],
            [ApprovalLevel::DirekturUtamaKeuangan, 250_000_001, null],
        ];
        $electronicLoan = [
            [ApprovalLevel::KepalaCabang, 0, 3_000_000],
            [ApprovalLevel::AreaManager, 3_000_001, 10_000_000],
            [ApprovalLevel::Gm, 10_000_001, 15_000_000],
            [ApprovalLevel::DirekturUtama, 15_000_001, 20_000_000],
            [ApprovalLevel::DirekturUtamaKeuangan, 20_000_001, null],
        ];

        $rates = [
            'REG' => [[ApprovalLevel::KepalaCabang, 1.80, null], [ApprovalLevel::AreaManager, 1.70, 1.79], [ApprovalLevel::GmDirekturUtama, 1.00, 1.69]],
            'OPB' => [[ApprovalLevel::KepalaCabang, 1.35, null], [ApprovalLevel::AreaManager, 1.30, 1.34], [ApprovalLevel::GmDirekturUtama, 1.00, 1.29]],
            'OPH' => [[ApprovalLevel::KepalaCabang, 1.00, null], [ApprovalLevel::AreaManager, 0.60, 0.99], [ApprovalLevel::GmDirekturUtama, 0.10, 0.59]],
            'ELK' => [[ApprovalLevel::KepalaCabang, 8.00, null], [ApprovalLevel::AreaManager, 7.50, 7.99], [ApprovalLevel::GmDirekturUtama, 7.00, 7.49]],
        ];

        $ltvs = [
            [[ApprovalLevel::KepalaCabang, 0, 98.00], [ApprovalLevel::GmDirekturUtama, 98.01, 110.00]],
            [[ApprovalLevel::KepalaCabang, 0, 96.00], [ApprovalLevel::GmDirekturUtama, 96.01, 110.00]],
            [[ApprovalLevel::KepalaCabang, 0, 93.00], [ApprovalLevel::GmDirekturUtama, 93.01, 110.00]],
            [[ApprovalLevel::KepalaCabang, 0, 90.00], [ApprovalLevel::GmDirekturUtama, 90.01, 100.00]],
            [[ApprovalLevel::KepalaCabang, 0, 88.00], [ApprovalLevel::AreaManager, 88.01, 90.00], [ApprovalLevel::GmDirekturUtama, 90.01, 100.00]],
            [[ApprovalLevel::KepalaCabang, 0, 83.00], [ApprovalLevel::AreaManager, 83.01, 85.00], [ApprovalLevel::GmDirekturUtama, 85.01, 100.00]],
        ];

        foreach (Company::all() as $company) {
            foreach ($products as $code => $productId) {
                foreach ($code === 'ELK' ? $electronicLoan : $regularLoan as [$level, $min, $max]) {
                    LoanLimit::create(['company_id' => $company->id, 'product_id' => $productId, 'level' => $level, 'min_amount' => $min, 'max_amount' => $max]);
                }

                foreach ($rates[$code] as [$level, $min, $max]) {
                    RateLimit::create(['company_id' => $company->id, 'product_id' => $productId, 'level' => $level, 'min_rate' => $min, 'max_rate' => $max]);
                }
            }

            foreach ($ltvs as $index => $rows) {
                foreach ($rows as [$level, $min, $max]) {
                    LtvLimit::create(['company_id' => $company->id, 'collateral_category_id' => $categories[$index], 'level' => $level, 'min_ltv' => $min, 'max_ltv' => $max]);
                }
            }

            StleValue::create(['company_id' => $company->id, 'value' => 2_125_000, 'effective_from' => '2026-10-01']);
        }
    }
}
