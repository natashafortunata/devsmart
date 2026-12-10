<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tampilan ponsel: halaman memakai viewport ponsel, grid utama tidak melebar karena tabel,
 * dan daftar Pengajuan/Arsip punya tampilan kartu untuk layar kecil.
 */
class MobileLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_pages_declare_mobile_viewport_and_browser_theme_color(): void
    {
        $meta = ['<meta name="viewport" content="width=device-width, initial-scale=1">', '<meta name="theme-color" content="#18355d">'];

        $this->get(route('login'))->assertSeeInOrder($meta, false);
        $this->actingAs($this->user('kacab.jnp'))->get(route('dashboard'))->assertSeeInOrder($meta, false);
    }

    public function test_main_grids_use_a_single_shrinkable_column_on_phones(): void
    {
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->get(route('dashboard'))->assertSee('grid grid-cols-1 gap-6 xl:grid-cols-3', false);
        $this->actingAs($kacab)->get(route('submissions.create'))->assertSee('grid grid-cols-1 gap-6 xl:grid-cols-3', false);
        $this->actingAs($this->user('admin'))->get(route('master.roles.index'))->assertSee('grid grid-cols-2 gap-1 rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-200 sm:flex', false);
    }

    public function test_submission_and_archive_lists_have_card_view_for_phones(): void
    {
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->get(route('submissions.index'))
            ->assertSeeInOrder(['sm:hidden', 'Belum ada pengajuan di sini.', 'hidden overflow-hidden sm:block', '<table'], false);
        $this->actingAs($kacab)->get(route('archive.index'))
            ->assertSeeInOrder(['sm:hidden', 'Tidak ada arsip yang cocok dengan pencarian.', 'hidden overflow-hidden sm:block', '<table'], false);
    }

    public function test_company_logo_url_follows_the_address_used_by_the_device(): void
    {
        $company = Company::where('code', 'GHTS')->firstOrFail();
        $company->update(['logo_path' => 'logos/ghts.png']);
        $admin = $this->user('admin');

        // Emulator Android membuka laptop lewat 10.0.2.2; logo tidak boleh menunjuk ke localhost (APP_URL).
        $this->actingAs($admin)->get('http://10.0.2.2:8000/')
            ->assertOk()
            ->assertSee('src="http://10.0.2.2:8000/storage/logos/ghts.png"', false)
            ->assertDontSee(config('app.url').'/storage/logos/ghts.png', false);

        $this->actingAs($admin)->get('http://192.168.1.20:8000/master/perusahaan')
            ->assertSee('http://192.168.1.20:8000/storage/logos/ghts.png', false);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
