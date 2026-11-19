<?php

namespace Database\Seeders;

use App\Models\AdminFee;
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
            ['kepala_cabang', 0, 25_000_000],
            ['area_manager', 25_000_001, 75_000_000],
            ['gm', 75_000_001, 150_000_000],
            ['direktur_utama', 150_000_001, 250_000_000],
            ['direktur_utama_keuangan', 250_000_001, null],
        ];
        $electronicLoan = [
            ['kepala_cabang', 0, 3_000_000],
            ['area_manager', 3_000_001, 10_000_000],
            ['gm', 10_000_001, 15_000_000],
            ['direktur_utama', 15_000_001, 20_000_000],
            ['direktur_utama_keuangan', 20_000_001, null],
        ];

        $rates = [
            'REG' => [['kepala_cabang', 1.80, null], ['area_manager', 1.70, 1.79], ['gm_direktur_utama', 1.00, 1.69]],
            'OPB' => [['kepala_cabang', 1.35, null], ['area_manager', 1.30, 1.34], ['gm_direktur_utama', 1.00, 1.29]],
            'OPH' => [['kepala_cabang', 1.00, null], ['area_manager', 0.60, 0.99], ['gm_direktur_utama', 0.10, 0.59]],
            'ELK' => [['kepala_cabang', 8.00, null], ['area_manager', 7.50, 7.99], ['gm_direktur_utama', 7.00, 7.49]],
        ];

        $ltvs = [
            [['kepala_cabang', 0, 98.00], ['gm_direktur_utama', 98.01, 110.00]],
            [['kepala_cabang', 0, 96.00], ['gm_direktur_utama', 96.01, 110.00]],
            [['kepala_cabang', 0, 93.00], ['gm_direktur_utama', 93.01, 110.00]],
            [['kepala_cabang', 0, 90.00], ['gm_direktur_utama', 90.01, 100.00]],
            [['kepala_cabang', 0, 88.00], ['area_manager', 88.01, 90.00], ['gm_direktur_utama', 90.01, 100.00]],
            [['kepala_cabang', 0, 83.00], ['area_manager', 83.01, 85.00], ['gm_direktur_utama', 85.01, 100.00]],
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

            // Master Biaya Administrasi: tiering SE 018/PT. GHA-DIR/IV/2026 untuk produk yang diatur SE tersebut.
            foreach ($products as $code => $productId) {
                if (! AdminFee::appliesToProductCode($code)) {
                    continue;
                }
                foreach (AdminFee::SE_018_TIERS as [$min, $max, $fee]) {
                    AdminFee::firstOrCreate(
                        ['company_id' => $company->id, 'product_id' => $productId, 'min_amount' => $min],
                        ['max_amount' => $max, 'fee' => $fee],
                    );
                }
            }
        }
    }
}
