<?php

use App\Models\AdminFee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Isi tiering SE 018 untuk produk Gadai Emas Reguler bila kodenya bukan REG (mis. GEM), dicari dari kode
     * atau nama produk. Perusahaan yang sudah punya golongan untuk produk tersebut tidak diubah.
     */
    public function up(): void
    {
        $productId = DB::table('products')->whereIn('code', [AdminFee::SE_018_PRODUCT_CODE, 'GEM'])->orderBy('id')->value('id')
            ?? DB::table('products')->where('name', 'Gadai Reguler')->value('id');

        if (! $productId) {
            return;
        }

        $now = now();
        foreach (DB::table('companies')->pluck('id') as $companyId) {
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

    /**
     * Data master dibiarkan; golongan dapat dihapus lewat Master Biaya Administrasi.
     */
    public function down(): void
    {
        //
    }
};
