<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Taksiran per barang dihitung sistem: (karat / karat maksimal) x STLE x berat bersih.
     */
    public function up(): void
    {
        Schema::table('submission_collaterals', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_karat')->default(24)->after('karat');
            $table->decimal('net_weight', 10, 2)->nullable()->after('max_karat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submission_collaterals', function (Blueprint $table) {
            $table->dropColumn(['max_karat', 'net_weight']);
        });
    }
};
