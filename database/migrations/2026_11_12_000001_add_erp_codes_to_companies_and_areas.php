<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode perusahaan dan kode area dari Master Cabang (Gadai ERP).
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('erp_code', 10)->nullable()->unique()->after('code');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->string('code', 10)->nullable()->unique()->after('company_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropUnique(['erp_code']);
            $table->dropColumn('erp_code');
        });
    }
};
