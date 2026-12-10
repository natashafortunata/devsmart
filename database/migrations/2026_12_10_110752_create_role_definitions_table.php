<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar peran yang dapat diatur Admin di Master Peranan: nama tampilan peran bawaan dapat diubah,
     * dan peran baru dapat ditambahkan dengan mengikuti salah satu peran bawaan (peran dasar).
     */
    public function up(): void
    {
        Schema::create('role_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('name', 100);
            $table->string('base_role', 40);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        $now = now();
        DB::table('role_definitions')->insert(collect(Role::cases())->map(fn (Role $role) => [
            'code' => $role->value,
            'name' => $role->defaultLabel(),
            'base_role' => $role->value,
            'is_system' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_definition_id')->nullable()->after('role')->constrained('role_definitions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_definition_id');
        });

        Schema::dropIfExists('role_definitions');
    }
};
