<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master HPS (Harga Pasar Setempat) Handphone dan Laptop. Setiap upload menggantikan data sebelumnya
 * dari jenis yang sama: data lama otomatis nonaktif tetapi tetap tersimpan untuk pengajuan yang sudah memakainya.
 * Kategori barang jaminan bertanda HPS ditaksir dari harga HPS, bukan dari karat dan berat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('market_price_uploads', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('file_name');
            $table->unsignedInteger('row_count')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['type', 'is_active']);
        });

        Schema::create('market_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('market_price_upload_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('company_scope', 20)->default('ALL');
            $table->string('brand', 100);
            $table->string('model', 150);
            $table->string('series', 100)->nullable();
            $table->string('ram', 30)->nullable();
            $table->string('storage', 30)->nullable();
            $table->string('storage_type', 30)->nullable();
            $table->string('vga', 100)->nullable();
            $table->string('year', 10)->nullable();
            $table->decimal('price', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['type', 'is_active']);
        });

        Schema::table('collateral_categories', function (Blueprint $table) {
            $table->string('hps_type', 10)->nullable()->after('karat_to');
        });

        DB::table('collateral_categories')->whereRaw('lower(name) in (?, ?)', ['handphone', 'hp'])->update(['hps_type' => 'hp']);
        DB::table('collateral_categories')->whereRaw('lower(name) = ?', ['laptop'])->update(['hps_type' => 'laptop']);

        Schema::table('submission_collaterals', function (Blueprint $table) {
            $table->foreignId('market_price_id')->nullable()->after('collateral_category_id')->constrained()->nullOnDelete();
            $table->decimal('unit_price', 15, 2)->nullable()->after('market_price_id');
        });
    }

    public function down(): void
    {
        Schema::table('submission_collaterals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('market_price_id');
            $table->dropColumn('unit_price');
        });

        Schema::table('collateral_categories', function (Blueprint $table) {
            $table->dropColumn('hps_type');
        });

        Schema::dropIfExists('market_prices');
        Schema::dropIfExists('market_price_uploads');
    }
};
