<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kebijakan kata sandi: wajib ganti kata sandi sementara, waktu ganti terakhir,
     * dan log audit perubahan kata sandi yang hanya dapat dilihat Administrator.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
            $table->timestamp('password_changed_at')->nullable()->after('must_change_password');
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->boolean('admin_only')->default(false)->after('ip_address');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['must_change_password', 'password_changed_at']);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn('admin_only');
        });
    }
};
