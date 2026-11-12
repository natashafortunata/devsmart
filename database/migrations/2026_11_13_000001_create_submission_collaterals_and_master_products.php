<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Produk Gadai dan Master Kategori Barang Jaminan (status aktif), serta barang jaminan
     * lebih dari satu per pengajuan. Data barang jaminan lama dipindahkan menjadi barang pertama.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('name');
        });

        Schema::table('collateral_categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('sort_order');
        });

        Schema::create('submission_collaterals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('collateral_category_id')->constrained();
            $table->string('description', 500);
            $table->unsignedTinyInteger('karat')->nullable();
            $table->decimal('appraisal', 15, 2)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        $now = now();
        foreach (DB::table('submissions')->select('id', 'collateral_category_id', 'karat', 'collateral_description', 'appraisal')->orderBy('id')->get() as $submission) {
            DB::table('submission_collaterals')->insert([
                'submission_id' => $submission->id,
                'collateral_category_id' => $submission->collateral_category_id,
                'description' => $submission->collateral_description,
                'karat' => $submission->karat,
                'appraisal' => $submission->appraisal,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('collateral_category_id');
        });

        Schema::table('submissions', function (Blueprint $table) {
            $table->dropColumn(['karat', 'collateral_description']);
        });

        foreach (['produk', 'kategori_jaminan'] as $menu) {
            DB::table('menu_permissions')->insertOrIgnore([
                'menu' => $menu, 'role' => 'internal_audit', 'access' => 'view', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->foreignId('collateral_category_id')->nullable()->after('product_id')->constrained();
            $table->unsignedTinyInteger('karat')->nullable()->after('collateral_category_id');
            $table->string('collateral_description')->nullable()->after('customer_address');
        });

        foreach (DB::table('submission_collaterals')->orderBy('sort_order')->get()->groupBy('submission_id') as $submissionId => $items) {
            $first = $items->first();
            DB::table('submissions')->where('id', $submissionId)->update([
                'collateral_category_id' => $first->collateral_category_id,
                'karat' => $first->karat,
                'collateral_description' => $items->pluck('description')->implode('; '),
            ]);
        }

        Schema::dropIfExists('submission_collaterals');
        DB::table('menu_permissions')->whereIn('menu', ['produk', 'kategori_jaminan'])->delete();

        Schema::table('collateral_categories', fn (Blueprint $table) => $table->dropColumn('is_active'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('is_active'));
    }
};
