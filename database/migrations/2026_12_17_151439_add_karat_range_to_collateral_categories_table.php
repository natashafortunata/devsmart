<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batas karatase yang boleh diinput per kategori barang jaminan. Kosong berarti 1 sampai karat maksimal (24).
 * Perhiasan non produk Hartadinata 16-23 karat: 16-24; di bawah 16 karat: 6-16.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collateral_categories', function (Blueprint $table) {
            $table->unsignedTinyInteger('karat_from')->nullable()->after('is_precious_metal');
            $table->unsignedTinyInteger('karat_to')->nullable()->after('karat_from');
        });

        DB::table('collateral_categories')->where('name', 'like', '%16-23 karat%')->update(['karat_from' => 16, 'karat_to' => 24]);
        DB::table('collateral_categories')->where('name', 'like', '%< 16 karat%')->update(['karat_from' => 6, 'karat_to' => 16]);
    }

    public function down(): void
    {
        Schema::table('collateral_categories', function (Blueprint $table) {
            $table->dropColumn(['karat_from', 'karat_to']);
        });
    }
};
