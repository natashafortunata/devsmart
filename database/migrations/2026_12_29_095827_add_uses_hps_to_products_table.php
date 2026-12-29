<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Produk gadai yang taksirannya memakai HPS (Gadai Elektronik): barang jaminannya Handphone/Laptop
     * dan taksiran = harga HPS x jumlah, menggantikan STLE pada produk emas.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('uses_hps')->default(false)->after('name');
        });

        DB::table('products')
            ->where(fn ($query) => $query->whereIn(DB::raw('upper(code)'), ['ELK', 'GEL'])->orWhere(DB::raw('lower(name)'), 'like', '%elektronik%'))
            ->update(['uses_hps' => true]);
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('uses_hps'));
    }
};
