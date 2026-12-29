<?php

namespace Database\Seeders;

use App\Models\CollateralCategory;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Perusahaan, area, dan cabang dari Master Cabang (Gadai ERP), serta produk gadai
 * dan kategori barang jaminan sesuai Dokumentasi Analisis Sistem SMART.
 */
class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(BranchMasterSeeder::class);

        foreach ([
            ['code' => 'REG', 'name' => 'Gadai Reguler'],
            ['code' => 'OPB', 'name' => 'Gadai Opsi Bulanan'],
            ['code' => 'OPH', 'name' => 'Gadai Opsi Hartadinata'],
            ['code' => 'ELK', 'name' => 'Gadai Elektronik', 'uses_hps' => true],
        ] as $product) {
            Product::create($product);
        }

        foreach ([
            ['name' => 'LM Emasku, LM Emasku Anabul, LM BSI Gold', 'requires_karat' => false, 'is_precious_metal' => true],
            ['name' => 'LM Antam, LM Emaskita, Perhiasan Kencana Hartadinata', 'requires_karat' => false, 'is_precious_metal' => true],
            ['name' => 'LM non produk Hartadinata/Antam', 'requires_karat' => false, 'is_precious_metal' => true],
            ['name' => 'Perhiasan produk Hartadinata', 'requires_karat' => false],
            ['name' => 'Perhiasan non produk Hartadinata 16-23 karat', 'requires_karat' => true, 'karat_from' => 16, 'karat_to' => 24],
            ['name' => 'Perhiasan non produk Hartadinata < 16 karat', 'requires_karat' => true, 'karat_from' => 6, 'karat_to' => 16],
            ['name' => 'Handphone', 'requires_karat' => false, 'hps_type' => 'hp'],
            ['name' => 'Laptop', 'requires_karat' => false, 'hps_type' => 'laptop'],
        ] as $index => $category) {
            CollateralCategory::create($category + ['sort_order' => $index + 1]);
        }
    }
}
