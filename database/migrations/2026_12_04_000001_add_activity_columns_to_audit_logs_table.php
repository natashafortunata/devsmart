<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log audit mencatat seluruh aktivitas user (buka menu, tambah, ubah, hapus, masuk/keluar),
     * bukan hanya perubahan master.
     */
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('username', 100)->nullable()->after('user_id');
            $table->string('description')->nullable()->after('username');
            $table->string('method', 10)->nullable()->after('new_values');
            $table->string('url', 500)->nullable()->after('method');
            $table->string('ip_address', 45)->nullable()->after('url');
            $table->string('subject_type')->nullable()->change();
            $table->index('username');
        });

        foreach (['dibuat' => 'create', 'diubah' => 'update', 'dihapus' => 'delete'] as $old => $new) {
            DB::table('audit_logs')->where('action', $old)->update(['action' => $new]);
        }

        DB::table('audit_logs')->whereNull('description')->update(['description' => DB::raw("'Perubahan master ' || subject_type")]);

        DB::table('users')->select(['id', 'username'])->orderBy('id')->each(function (object $user): void {
            DB::table('audit_logs')->where('user_id', $user->id)->whereNull('username')->update(['username' => $user->username]);
        });
    }

    public function down(): void
    {
        foreach (['create' => 'dibuat', 'update' => 'diubah', 'delete' => 'dihapus'] as $new => $old) {
            DB::table('audit_logs')->where('action', $new)->update(['action' => $old]);
        }

        DB::table('audit_logs')->whereNull('subject_type')->delete();

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropIndex(['username']);
            $table->dropColumn(['username', 'description', 'method', 'url', 'ip_address']);
            $table->string('subject_type')->nullable(false)->change();
        });
    }
};
