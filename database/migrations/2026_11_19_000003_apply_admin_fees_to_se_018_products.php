<?php

use App\Models\AdminFee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tiering biaya administrasi SE 018 juga berlaku untuk GEM, GOH, REM, ROH, REB, dan RMU. Produk yang belum ada
     * dibuat (hanya pada database yang sudah berisi produk), lalu tiering diisi untuk setiap perusahaan yang belum
     * memiliki golongan pada produk tersebut.
     */
    public function up(): void
    {
        if (! DB::table('products')->exists()) {
            return;
        }

        $now = now();
        $companies = DB::table('companies')->pluck('id');

        foreach (AdminFee::SE_018_PRODUCTS as $code => $name) {
            $productId = DB::table('products')->where('code', $code)->value('id')
                ?? DB::table('products')->insertGetId(['code' => $code, 'name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);

            foreach ($companies as $companyId) {
                if (DB::table('admin_fees')->where('company_id', $companyId)->where('product_id', $productId)->exists()) {
                    continue;
                }

                foreach (AdminFee::SE_018_TIERS as [$min, $max, $fee]) {
                    DB::table('admin_fees')->insert([
                        'company_id' => $companyId, 'product_id' => $productId,
                        'min_amount' => $min, 'max_amount' => $max, 'fee' => $fee,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    /**
     * Data master dibiarkan; produk dan golongan dapat diubah lewat menu master.
     */
    public function down(): void
    {
        //
    }
};
