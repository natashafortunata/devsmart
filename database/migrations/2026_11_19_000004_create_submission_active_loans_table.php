<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rincian pinjaman aktif nasabah untuk Deviasi One Obligor (tanggal pencairan, nomor SBG, nominal).
     */
    public function up(): void
    {
        Schema::create('submission_active_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->date('disbursed_on');
            $table->string('sbg_number', 50);
            $table->decimal('amount', 15, 2);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index('submission_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submission_active_loans');
    }
};
