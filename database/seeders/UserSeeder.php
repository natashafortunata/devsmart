<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Hanya membuat akun Administrator. Akun lain dibuat Admin lewat menu Pengguna.
 * Kata sandi awal "password"; segera ganti setelah login pertama di server produksi.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['username' => 'admin'], [
            'name' => 'Administrator',
            'email' => 'admin@smart.test',
            'password' => 'password',
            'role' => Role::Admin,
            'position' => 'Admin SMART (Head Office)',
        ]);
    }
}
