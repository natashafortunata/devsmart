<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rincian barang jaminan sesuai formulir gadai: jumlah, satuan, dan berat kotor (berat bersih sudah ada).
     */
    public function up(): void
    {
        Schema::table('submission_collaterals', function (Blueprint $table) {
            $table->unsignedSmallInteger('quantity')->default(1)->after('description');
            $table->string('unit', 20)->default('pcs')->after('quantity');
            $table->decimal('gross_weight', 10, 2)->nullable()->after('max_karat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submission_collaterals', function (Blueprint $table) {
            $table->dropColumn(['quantity', 'unit', 'gross_weight']);
        });
    }
};
