<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jabatan tambahan: satu pengguna dapat merangkap jabatan lain sebagai pejabat alternatif,
     * mis. Direktur PT GCDA yang juga GM Operasional (alternatif GM Sales & Distribution).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('secondary_role', 30)->nullable()->after('position');
            $table->string('secondary_position')->nullable()->after('secondary_role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['secondary_role', 'secondary_position']);
        });
    }
};
