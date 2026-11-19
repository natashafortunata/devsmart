<?php

use App\Models\AdminFee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Biaya Administrasi (SE 018/PT. GHA-DIR/IV/2026) dan Deviasi Biaya Administrasi pada pengajuan.
     */
    public function up(): void
    {
        Schema::create('admin_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('min_amount', 15, 2)->default(0);
            $table->decimal('max_amount', 15, 2)->nullable();
            $table->decimal('fee', 15, 2);
            $table->timestamps();

            $table->index(['company_id', 'product_id', 'min_amount']);
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->decimal('admin_fee_normal', 15, 2)->nullable()->after('rate_requested');
            $table->decimal('admin_fee_requested', 15, 2)->nullable()->after('admin_fee_normal');
        });

        // Isi tiering SE 018 untuk Gadai Reguler di semua perusahaan yang sudah ada.
        $productId = DB::table('products')->where('code', AdminFee::SE_018_PRODUCT_CODE)->value('id');
        if ($productId) {
            $now = now();
            foreach (DB::table('companies')->pluck('id') as $companyId) {
                foreach (AdminFee::SE_018_TIERS as [$min, $max, $fee]) {
                    DB::table('admin_fees')->insert([
                        'company_id' => $companyId, 'product_id' => $productId,
                        'min_amount' => $min, 'max_amount' => $max, 'fee' => $fee,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
        }

        DB::table('menu_permissions')->insertOrIgnore([
            'menu' => 'biaya_admin', 'role' => 'internal_audit', 'access' => 'view', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('menu_permissions')->where('menu', 'biaya_admin')->delete();

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['admin_fee_normal', 'admin_fee_requested']);
        });

        Schema::dropIfExists('admin_fees');
    }
};
