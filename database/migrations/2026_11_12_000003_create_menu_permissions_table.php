<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hak akses menu per peran (lihat / ubah), menggantikan hak akses ubah master deviasi.
     */
    public function up(): void
    {
        Schema::create('menu_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('menu', 30);
            $table->string('role', 30);
            $table->string('access', 10);
            $table->timestamps();

            $table->unique(['menu', 'role']);
        });

        $rows = [];
        $add = function (string $menu, string $role, string $access) use (&$rows): void {
            $rows["{$menu}.{$role}"] = ['menu' => $menu, 'role' => $role, 'access' => $access];
        };

        $branchUsers = ['teller', 'kepala_cabang'];
        $approvers = ['area_manager', 'direktur_pt', 'gm_sd', 'direktur_utama', 'direktur_keuangan', 'direktur_bo'];

        foreach ([...$branchUsers, ...$approvers, 'user_pusat', 'internal_audit'] as $role) {
            $add('pengajuan', $role, 'view');
            $add('arsip', $role, 'view');
        }

        foreach ($approvers as $role) {
            $add('persetujuan', $role, 'view');
        }

        foreach (['perusahaan', 'area', 'cabang', 'pengguna', 'pinjaman', 'sewa', 'ltv', 'stle', 'delegasi', 'log_audit'] as $menu) {
            $add($menu, 'internal_audit', 'view');
        }

        if (Schema::hasTable('master_permissions')) {
            foreach (DB::table('master_permissions')->get() as $permission) {
                $add($permission->master, $permission->role, 'edit');
            }

            Schema::drop('master_permissions');
        }

        $now = now();
        DB::table('menu_permissions')->insert(array_map(fn (array $row) => $row + ['created_at' => $now, 'updated_at' => $now], array_values($rows)));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('master_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('master', 20);
            $table->string('role', 30);
            $table->timestamps();

            $table->unique(['master', 'role']);
        });

        Schema::dropIfExists('menu_permissions');
    }
};
