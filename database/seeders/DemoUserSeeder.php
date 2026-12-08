<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun contoh untuk uji otomatis dan demo lokal. Tidak dijalankan oleh DatabaseSeeder.
 * Jalankan manual bila perlu: php artisan db:seed --class=DemoUserSeeder
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $ghts = Company::where('code', 'GHTS')->first();
        $gcda = Company::where('code', 'GCDA')->first();
        $jeneponto = Branch::where('code', 'C01011')->first();
        $banjarsari = Branch::where('code', 'A01005')->first();
        $areaSulsel = Area::where('code', '020')->first();
        $areaGcda = Area::where('code', '016')->first();

        $users = [
            ['pusat', 'User Pusat', Role::UserPusat, 'Divisi Operasional (Head Office)', []],
            ['audit', 'Internal Control & Audit', Role::InternalAudit, 'Internal Control & Audit', []],

            ['teller.jnp', 'Teller Jeneponto', Role::Teller, null, ['company_id' => $ghts->id, 'area_id' => $areaSulsel->id, 'branch_id' => $jeneponto->id]],
            ['penaksir.jnp', 'Penaksir Jeneponto', Role::Penaksir, 'Penaksir Jeneponto', ['company_id' => $ghts->id, 'area_id' => $areaSulsel->id, 'branch_id' => $jeneponto->id]],
            ['kacab.jnp', 'Muh Suharto', Role::KepalaCabang, 'Kepala Cabang Jeneponto', ['company_id' => $ghts->id, 'area_id' => $areaSulsel->id, 'branch_id' => $jeneponto->id]],
            ['am.sulsel', 'Muh Nur Fajri', Role::AreaManager, 'Area Manager GHTS Jeneponto', ['company_id' => $ghts->id, 'area_id' => $areaSulsel->id]],
            ['aom.sulsel', 'Area Operation Manager Sulsel', Role::AreaOperationManager, 'Area Operation Manager', ['company_id' => $ghts->id, 'is_alternate' => true]],

            ['teller.bjs', 'Teller Banjarsari', Role::Teller, null, ['company_id' => $gcda->id, 'area_id' => $areaGcda->id, 'branch_id' => $banjarsari->id]],
            ['kacab.bjs', 'Yoni Gustian', Role::KepalaCabang, 'Kepala Cabang Banjarsari', ['company_id' => $gcda->id, 'area_id' => $areaGcda->id, 'branch_id' => $banjarsari->id]],
            ['am.gcda', 'Niko Eduard Rubenov G', Role::AreaManager, 'Area Manager Jasela', ['company_id' => $gcda->id, 'area_id' => $areaGcda->id]],
            // Direksi GCDA: keduanya menandatangani pengajuan GCDA yang sampai level Direktur Utama.
            ['dir.gcda', 'Suyat', Role::DirekturPt, 'Direktur Utama', ['company_id' => $gcda->id, 'signing_order' => 1]],
            ['dir.gcda2', 'Litan', Role::DirekturPt, 'Direktur', ['company_id' => $gcda->id, 'signing_order' => 2]],

            ['gm.sd', 'Teguh Sutejo', Role::GmSalesDistribution, 'GM Sales & Distribution', []],
            ['gm.ops', 'GM Operasional', Role::GmSalesDistribution, 'GM Operasional', ['is_alternate' => true]],
            ['dirut', 'Beny Witjaksono', Role::DirekturUtama, 'Direktur Utama', []],
            ['dirkeu', 'Direktur Keuangan', Role::DirekturKeuangan, 'Direktur Keuangan', []],
            ['dir.bo', 'Ong Deny', Role::DirekturBisnisOperasional, 'Direktur Bisnis & Operasional', ['is_alternate' => true]],
        ];

        foreach ($users as [$username, $name, $role, $position, $extra]) {
            User::firstOrCreate(['username' => $username], [
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'position' => $position,
            ] + $extra);
        }
    }
}
