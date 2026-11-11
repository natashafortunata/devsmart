<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun contoh untuk pengembangan dan uji coba lokal.
 * Semua akun memakai kata sandi awal "password"; ganti sebelum dipakai di server produksi.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $ghts = Company::where('code', 'GHTS')->first();
        $gcda = Company::where('code', 'GCDA')->first();
        $jeneponto = Branch::where('code', 'JNP')->first();
        $banjarsari = Branch::where('code', 'BJS')->first();
        $areaSulsel = Area::where('name', 'Area Sulawesi Selatan')->first();
        $areaGcda = Area::where('name', 'Area GCDA Selatan')->first();

        $users = [
            ['admin', 'Admin Pusat', Role::Admin, 'Admin SMART (Head Office)', []],
            ['pusat', 'User Pusat', Role::UserPusat, 'Internal Control & Audit', []],

            ['teller.jnp', 'Teller Jeneponto', Role::Teller, null, ['company_id' => $ghts->id, 'area_id' => $areaSulsel->id, 'branch_id' => $jeneponto->id]],
            ['kacab.jnp', 'Muh Suharto', Role::KepalaCabang, 'Kepala Cabang Jeneponto', ['company_id' => $ghts->id, 'area_id' => $areaSulsel->id, 'branch_id' => $jeneponto->id]],
            ['am.sulsel', 'Muh Nur Fajri', Role::AreaManager, 'Area Manager Sulawesi Selatan', ['company_id' => $ghts->id, 'area_id' => $areaSulsel->id]],
            ['aom.sulsel', 'Area Operation Manager Sulsel', Role::AreaManager, 'Area Operation Manager', ['company_id' => $ghts->id, 'is_alternate' => true]],

            ['teller.bjs', 'Teller Banjarsari', Role::Teller, null, ['company_id' => $gcda->id, 'area_id' => $areaGcda->id, 'branch_id' => $banjarsari->id]],
            ['kacab.bjs', 'Yoni Gustian', Role::KepalaCabang, 'Kepala Cabang Banjarsari', ['company_id' => $gcda->id, 'area_id' => $areaGcda->id, 'branch_id' => $banjarsari->id]],
            ['am.gcda', 'Niko Eduard Rubenov G', Role::AreaManager, 'Area Manager GCDA Selatan', ['company_id' => $gcda->id, 'area_id' => $areaGcda->id]],
            ['dir.gcda', 'Suyat', Role::DirekturPt, 'Direktur GCDA', ['company_id' => $gcda->id]],
            ['dir.gcda2', 'Direktur GCDA 2', Role::DirekturPt, 'Direktur GCDA 2', ['company_id' => $gcda->id, 'is_alternate' => true]],

            ['gm.sd', 'Teguh Sutejo', Role::GmSalesDistribution, 'GM Sales & Distribution', []],
            ['gm.ops', 'GM Operasional', Role::GmSalesDistribution, 'GM Operasional', ['is_alternate' => true]],
            ['dirut', 'Beny Witjaksono', Role::DirekturUtama, 'Direktur Utama', []],
            ['dirkeu', 'Direktur Keuangan', Role::DirekturKeuangan, 'Direktur Keuangan', []],
            ['dir.bo', 'Ong Deny', Role::DirekturBisnisOperasional, 'Direktur Bisnis & Operasional', ['is_alternate' => true]],
        ];

        foreach ($users as [$username, $name, $role, $position, $extra]) {
            User::create([
                'username' => $username,
                'name' => $name,
                'email' => $username.'@smart.test',
                'password' => 'password',
                'role' => $role,
                'position' => $position,
            ] + $extra);
        }
    }
}
