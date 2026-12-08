<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Direksi PT penandatangan: setiap Direktur PT (pejabat utama, aktif) perusahaan pengajuan mendapat langkah
     * approval sendiri. Urutan kolom tanda tangannya mengikuti signing_order di Master Pengguna.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedSmallInteger('signing_order')->nullable()->after('is_alternate');
        });

        Schema::table('approval_steps', function (Blueprint $table) {
            $table->foreignId('assigned_user_id')->nullable()->after('role')->constrained('users')->nullOnDelete();
            $table->string('assigned_title')->nullable()->after('assigned_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('approval_steps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_user_id');
            $table->dropColumn('assigned_title');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('signing_order');
        });
    }
};
