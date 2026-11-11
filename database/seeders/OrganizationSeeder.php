<?php

namespace Database\Seeders;

use App\Models\CollateralCategory;
use App\Models\Company;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Perusahaan grup, area, cabang contoh, produk gadai, dan kategori barang jaminan
 * sesuai Dokumentasi Analisis Sistem SMART.
 */
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            ['code' => 'GHTS', 'name' => 'PT Gadai Hartadinata Terang Sejati', 'logo_color' => '#B08934', 'director_has_access' => false],
            ['code' => 'GCDA', 'name' => 'PT Gadai Cahaya Dana Abadi', 'logo_color' => '#1F6FB2', 'director_has_access' => true],
            ['code' => 'GCAM', 'name' => 'PT GCAM', 'logo_color' => '#2E8B57', 'director_has_access' => true],
            ['code' => 'GJRM', 'name' => 'PT GJRM', 'logo_color' => '#8E44AD', 'director_has_access' => true],
            ['code' => 'GCTA', 'name' => 'PT GCTA', 'logo_color' => '#C0392B', 'director_has_access' => true],
            ['code' => 'GTAM', 'name' => 'PT GTAM', 'logo_color' => '#16A085', 'director_has_access' => true],
        ];

        foreach ($companies as $data) {
            Company::create($data);
        }

        $ghts = Company::where('code', 'GHTS')->first();
        $gcda = Company::where('code', 'GCDA')->first();

        $sulsel = $ghts->areas()->create(['name' => 'Area Sulawesi Selatan']);
        $ghts->branches()->create(['area_id' => $sulsel->id, 'code' => 'JNP', 'name' => 'Cabang Jeneponto', 'address' => 'Jeneponto, Sulawesi Selatan']);

        $selatan = $gcda->areas()->create(['name' => 'Area GCDA Selatan']);
        $gcda->branches()->create(['area_id' => $selatan->id, 'code' => 'BJS', 'name' => 'Cabang Banjarsari', 'address' => 'Jl. Raya Banjarsari No.122']);

        foreach ([
            ['code' => 'REG', 'name' => 'Gadai Reguler'],
            ['code' => 'OPB', 'name' => 'Gadai Opsi Bulanan'],
            ['code' => 'OPH', 'name' => 'Gadai Opsi Hartadinata'],
            ['code' => 'ELK', 'name' => 'Gadai Elektronik'],
        ] as $product) {
            Product::create($product);
        }

        foreach ([
            ['name' => 'LM Emasku, LM Emasku Anabul, LM BSI Gold', 'requires_karat' => false],
            ['name' => 'LM Antam, LM Emaskita, Perhiasan Kencana Hartadinata', 'requires_karat' => false],
            ['name' => 'LM non produk Hartadinata/Antam', 'requires_karat' => false],
            ['name' => 'Perhiasan produk Hartadinata', 'requires_karat' => false],
            ['name' => 'Perhiasan non produk Hartadinata 16-23 karat', 'requires_karat' => true],
            ['name' => 'Perhiasan non produk Hartadinata < 16 karat', 'requires_karat' => true],
        ] as $index => $category) {
            CollateralCategory::create($category + ['sort_order' => $index + 1]);
        }
    }
}
