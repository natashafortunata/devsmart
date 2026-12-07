<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori logam mulia (LM) memiliki karatase tetap 24 karat, sehingga karatase tidak diisi manual di formulir pengajuan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collateral_categories', function (Blueprint $table) {
            $table->boolean('is_precious_metal')->default(false)->after('requires_karat');
        });

        DB::table('collateral_categories')->where('name', 'like', 'LM %')->update(['is_precious_metal' => true]);
    }

    public function down(): void
    {
        Schema::table('collateral_categories', function (Blueprint $table) {
            $table->dropColumn('is_precious_metal');
        });
    }
};
