<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Jabatan (level wewenang pada master deviasi) dan hak akses ubah master deviasi.
     */
    public function up(): void
    {
        Schema::create('approval_positions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->unsignedSmallInteger('rank');
            $table->json('roles');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('master_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('master', 20);
            $table->string('role', 30);
            $table->timestamps();

            $table->unique(['master', 'role']);
        });

        $now = now();
        DB::table('approval_positions')->insert(collect([
            ['kepala_cabang', 'Kepala Cabang', 0, []],
            ['area_manager', 'Area Manager', 1, ['area_manager']],
            ['gm', 'GM Sales & Distribution', 2, ['gm_sd']],
            ['gm_direktur_utama', 'GM S&D & Direktur Utama', 3, ['gm_sd', 'direktur_utama']],
            ['direktur_utama', 'Direktur Utama', 3, ['direktur_utama']],
            ['direktur_utama_keuangan', 'Direktur Utama & Direktur Keuangan', 4, ['direktur_utama', 'direktur_keuangan']],
        ])->map(fn (array $row) => [
            'code' => $row[0],
            'name' => $row[1],
            'rank' => $row[2],
            'roles' => json_encode($row[3]),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('master_permissions');
        Schema::dropIfExists('approval_positions');
    }
};
