<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AdminFee;
use App\Models\ApprovalPosition;
use App\Models\Area;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CollateralCategory;
use App\Models\Company;
use App\Models\LtvLimit;
use App\Models\MenuPermission;
use App\Models\Product;
use App\Models\User;
use App\Support\MenuCatalog;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_admin_uploads_company_logo(): void
    {
        $company = Company::where('code', 'GHTS')->first();

        $this->actingAs($this->user('admin'))->put(route('master.companies.update', $company), [
            'code' => 'GHTS', 'name' => $company->name, 'logo_color' => '#B08934', 'director_has_access' => 0,
            'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
        ])->assertSessionHasNoErrors();

        $company->refresh();
        $this->assertNotNull($company->logo_path);
        Storage::disk('public')->assertExists($company->logo_path);
        $this->assertStringStartsWith('data:image/png;base64,', $company->logoDataUri());
        $this->assertFalse($company->director_has_access);
    }

    public function test_company_logo_rejects_other_file_types(): void
    {
        $company = Company::where('code', 'GCDA')->first();

        $this->actingAs($this->user('admin'))->put(route('master.companies.update', $company), [
            'code' => 'GCDA', 'name' => $company->name, 'logo_color' => '#1F6FB2',
            'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('logo');

        // Batas unggah 5 MB: 4,5 MB diterima, di atas 5 MB ditolak.
        $this->actingAs($this->user('admin'))->put(route('master.companies.update', $company), [
            'code' => 'GCDA', 'name' => $company->name, 'logo_color' => '#1F6FB2',
            'logo' => UploadedFile::fake()->image('logo.png', 120, 120)->size(4608),
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->user('admin'))->put(route('master.companies.update', $company), [
            'code' => 'GCDA', 'name' => $company->name, 'logo_color' => '#1F6FB2',
            'logo' => UploadedFile::fake()->image('logo.png', 120, 120)->size(5121),
        ])->assertSessionHasErrors('logo');
    }

    public function test_areas_and_branches_are_managed_separately(): void
    {
        $admin = $this->user('admin');
        $company = Company::where('code', 'GHTS')->first();

        $this->actingAs($admin)->get(route('master.areas.index'))->assertOk()->assertSee('GHTS Jeneponto')
            ->assertSeeInOrder(['Area Bandung Raya', 'Area Jatura', 'Area GTAM Sumenep', 'Area GHTS Makassar', 'Area GHTS Jeneponto']);
        $this->actingAs($admin)->get(route('master.companies.index'))
            ->assertInertia(fn (Assert $page) => $page->component('Master/Companies')->where('companies', fn ($companies) => collect($companies)
                ->map(fn (array $company) => $company['code'].' · '.$company['erpCode'])->all() === ['GCDA · A01', 'GTAM · A02', 'GCTA · A03', 'GCAM · A04', 'GJRM · A05', 'GHTS · C01']))
            ->assertDontSee('ERP');
        $this->actingAs($admin)->post(route('master.areas.store'), ['company_id' => $company->id, 'code' => '099', 'name' => 'Area Uji'])->assertSessionHasNoErrors();
        $area = Area::where('code', '099')->firstOrFail();

        $this->actingAs($admin)->post(route('master.branches.store'), ['area_id' => $area->id, 'code' => 'c01999', 'name' => 'Cabang Uji'])->assertSessionHasNoErrors();
        $branch = Branch::where('code', 'C01999')->firstOrFail();
        $this->assertSame($company->id, $branch->company_id);

        $this->actingAs($admin)->get(route('master.branches.index', ['area_id' => $area->id]))->assertOk()->assertSee('Cabang Uji');
        $this->actingAs($admin)->delete(route('master.areas.destroy', $area))->assertStatus(422);
    }

    public function test_new_position_can_be_used_in_master_ltv(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('master.roles.positions.store'), [
            'name' => 'GM Sales Distribution Khusus', 'rank' => 2, 'roles' => ['gm_sd'],
        ])->assertSessionHasNoErrors();
        $position = ApprovalPosition::where('code', 'gm_sales_distribution_khusus')->firstOrFail();

        $company = Company::where('code', 'GHTS')->first();
        $this->actingAs($admin)->post(route('master.deviation.store', 'ltv'), [
            'company_id' => $company->id, 'collateral_category_id' => 1, 'level' => $position->code, 'min_ltv' => 120, 'max_ltv' => 125,
        ])->assertSessionHasNoErrors();

        $this->assertTrue(LtvLimit::where('level', $position->code)->exists());
        $this->actingAs($admin)->delete(route('master.roles.positions.destroy', $position))->assertStatus(422);
    }

    public function test_admin_manages_products_and_collateral_categories(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('master.products.store'), ['code' => 'gsy', 'name' => 'Gadai Syariah'])->assertSessionHasNoErrors();
        $product = Product::where('code', 'GSY')->firstOrFail();
        $this->actingAs($admin)->post(route('master.categories.store'), ['name' => 'Perhiasan emas putih', 'sort_order' => 7])->assertSessionHasNoErrors();
        $category = CollateralCategory::where('name', 'Perhiasan emas putih')->firstOrFail();
        $this->assertSame(7, $category->sort_order);
        $this->assertFalse($category->is_precious_metal);

        // Kategori LM ditandai logam mulia (karatase tetap 24 karat).
        $this->actingAs($admin)->post(route('master.categories.store'), ['name' => 'LM Galeri 24', 'sort_order' => 8, 'is_precious_metal' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(CollateralCategory::where('name', 'LM Galeri 24')->value('is_precious_metal'));
        $this->assertSame(3, CollateralCategory::where('name', 'like', 'LM %')->where('sort_order', '<=', 3)->where('is_precious_metal', true)->count());
        $this->actingAs($admin)->get(route('master.categories.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('preciousMetalKarat', 24)
                ->where('categories', fn ($categories) => collect($categories)->firstWhere('name', 'LM Galeri 24')['isPreciousMetal'] === true));

        // Batas karatase per kategori: kosong = 1-24; "sampai" tidak boleh lebih kecil dari "mulai" atau melebihi 24.
        $this->assertSame([1, 24], $category->karatRange());
        $this->assertSame([16, 24], CollateralCategory::where('sort_order', 5)->sole()->karatRange());
        $this->assertSame([6, 16], CollateralCategory::where('sort_order', 6)->sole()->karatRange());
        $this->actingAs($admin)->put(route('master.categories.update', $category), ['name' => 'Perhiasan emas putih', 'sort_order' => 7, 'karat_from' => 18, 'karat_to' => 10, 'is_active' => '1'])
            ->assertSessionHasErrors(['karat_to' => 'Karatase sampai tidak boleh lebih kecil dari karatase mulai.']);
        $this->actingAs($admin)->put(route('master.categories.update', $category), ['name' => 'Perhiasan emas putih', 'sort_order' => 7, 'karat_to' => 25, 'is_active' => '1'])
            ->assertSessionHasErrors('karat_to');
        $this->actingAs($admin)->put(route('master.categories.update', $category), ['name' => 'Perhiasan emas putih', 'sort_order' => 7, 'karat_from' => 10, 'karat_to' => 22, 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame([10, 22], $category->fresh()->karatRange());
        $this->actingAs($admin)->get(route('master.categories.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('maxKarat', 24)
                ->where('categories', fn ($categories) => collect($categories)->firstWhere('name', 'Perhiasan emas putih')['karatRange'] === [10, 22]));

        $this->actingAs($admin)->get(route('master.products.index'))->assertOk()->assertSeeInOrder(['ELK', 'GSY', 'OPB', 'OPH', 'REG']);
        $this->actingAs($admin)->get(route('master.categories.index'))->assertOk()->assertSee('Perhiasan emas putih');
        $this->actingAs($admin)->get(route('master.deviation.index', 'pinjaman'))->assertSee('GSY · Gadai Syariah');
        $this->actingAs($admin)->get(route('master.deviation.index', 'ltv'))->assertSee('Perhiasan emas putih');

        $kacab = $this->user('kacab.jnp');
        $this->actingAs($kacab)->get(route('submissions.create'))->assertSee('Gadai Syariah')->assertSee('Perhiasan emas putih');

        $this->actingAs($admin)->put(route('master.products.update', $product), ['code' => 'GSY', 'name' => 'Gadai Syariah'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('master.categories.update', $category), ['name' => 'Perhiasan emas putih', 'sort_order' => 7])->assertSessionHasNoErrors();
        $this->assertFalse($product->fresh()->is_active);
        $this->actingAs($kacab)->get(route('submissions.create'))->assertDontSee('Gadai Syariah')->assertDontSee('Perhiasan emas putih');

        $this->actingAs($admin)->delete(route('master.products.destroy', $product))->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete(route('master.categories.destroy', $category))->assertSessionHasNoErrors();
        $this->assertModelMissing($product);
        $this->assertModelMissing($category);

        $this->actingAs($this->user('audit'))->get(route('master.products.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
        $this->actingAs($this->user('audit'))->post(route('master.products.store'), ['code' => 'X1', 'name' => 'X'])->assertForbidden();
    }

    public function test_master_admin_fee_lists_se_018_tiers_and_rejects_overlap(): void
    {
        $admin = $this->user('admin');
        $company = Company::where('code', 'GHTS')->first();
        $regular = Product::where('code', 'REG')->first();

        $this->actingAs($admin)->get(route('master.admin-fees.index', ['company_id' => $company->id]))->assertOk()
            ->assertSeeInOrder(['REG · Gadai Reguler', 'Rp 5.000.001', 'Rp 10.000.000', 'Rp 50.000', 'tanpa batas', 'Rp 250.000']);

        $this->actingAs($admin)->post(route('master.admin-fees.store'), [
            'company_id' => $company->id, 'product_id' => $regular->id, 'min_amount' => 9_000_000, 'max_amount' => 12_000_000, 'fee' => 60_000,
        ])->assertSessionHasErrors('min_amount');

        $tier = AdminFee::where('company_id', $company->id)->where('product_id', $regular->id)->where('min_amount', 5_000_001)->first();
        $this->actingAs($admin)->put(route('master.admin-fees.update', $tier), [
            'company_id' => $company->id, 'product_id' => $regular->id, 'min_amount' => 5_000_001, 'max_amount' => 10_000_000, 'fee' => 55_000,
        ])->assertSessionHasNoErrors();
        $this->assertSame(55_000.0, AdminFee::normalFor($company->id, $regular->id, 10_000_000));

        $this->actingAs($this->user('audit'))->get(route('master.admin-fees.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
        $this->actingAs($this->user('audit'))->delete(route('master.admin-fees.destroy', $tier))->assertForbidden();
    }

    public function test_user_forms_load_on_demand(): void
    {
        $admin = $this->user('admin');
        $director = $this->user('dir.gcda');

        // Daftar tidak lagi memuat formulir per baris (ringan), hanya tombol yang memuat formulir saat dibuka.
        $list = $this->actingAs($admin)->get(route('master.users.index'))->assertOk();
        $this->assertStringNotContainsString('name="secondary_role"', $list->getContent());
        $list->assertSee(route('master.users.edit', $director));

        $this->actingAs($admin)->get(route('master.users.edit', $director))->assertOk()
            ->assertJsonPath('action', route('master.users.update', $director))
            ->assertJsonPath('user.username', $director->username)
            ->assertJsonPath('user.is_active', true);
        $this->actingAs($admin)->get(route('master.users.create'))->assertOk()
            ->assertJsonPath('action', route('master.users.store'))
            ->assertJsonPath('user', null);

        $this->actingAs($this->user('audit'))->get(route('master.users.edit', $director))->assertForbidden();
    }

    public function test_login_uses_username_and_counts_wrong_passwords(): void
    {
        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/Login')->where('maxFailedAttempts', 3))->assertDontSee('email');

        $attempt = fn (string $password) => $this->from(route('login'))->post(route('login.store'), ['username' => 'teller.jnp', 'password' => $password]);

        $attempt('salah-1')->assertSessionHasErrors(['password' => 'Salah kata sandi 1/3 kali, akun akan terkunci.']);
        $attempt('salah-2')->assertSessionHasErrors(['password' => 'Salah kata sandi 2/3 kali, akun akan terkunci.']);
        $attempt('salah-3')->assertSessionHasErrors(['password' => User::lockedMessage()]);
        $this->assertTrue($this->user('teller.jnp')->isLocked());
        $attempt('password')->assertSessionHasErrors('username');
        $this->assertGuest();

        // Login hanya dengan username; percobaan benar mengatur ulang hitungan.
        $this->from(route('login'))->post(route('login.store'), ['username' => 'kacab.jnp', 'password' => 'salah'])->assertSessionHasErrors('password');
        $this->post(route('login.store'), ['username' => 'kacab.jnp', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertSame(0, $this->user('kacab.jnp')->failed_attempts);

        auth()->logout();
        $this->from(route('login'))->post(route('login.store'), ['username' => 'tidak.ada', 'password' => 'x'])
            ->assertSessionHasErrors(['username' => 'Username tidak terdaftar atau tidak aktif.']);
    }

    public function test_area_operation_manager_is_area_level_alternate(): void
    {
        $area = Area::where('code', '020')->firstOrFail();

        $this->actingAs($this->user('admin'))->post(route('master.users.store'), [
            'name' => 'AOM Jeneponto', 'username' => 'aom.jnp',
            'role' => 'area_operation_manager', 'area_id' => $area->id, 'password' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $aom = $this->user('aom.jnp');
        // Kata sandi dari Admin bersifat sementara; anggap sudah diganti agar menu lain dapat dibuka.
        $this->assertTrue($aom->must_change_password);
        $aom->forceFill(['must_change_password' => false])->save();
        $this->assertTrue($aom->is_alternate);
        $this->assertSame($area->company_id, $aom->company_id);
        $this->assertTrue($aom->role->isApprover());
        $this->assertSame(1, $aom->role->approvalSequence());
        $this->assertSame(1, $aom->role->approvalSheet());

        $this->actingAs($aom)->get(route('approvals.index'))->assertOk();
        $this->actingAs($this->user('admin'))->get(route('approvals.index'))->assertOk();
        $form = $this->actingAs($this->user('admin'))->get(route('master.users.create'))->assertOk();
        $this->assertContains((string) $area->id, array_column($form->json('areas'), 'id'));
        $this->actingAs($aom)->get(route('submissions.create'))->assertForbidden();
    }

    public function test_direktur_pt_is_automatic_and_cannot_be_created_as_position(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('master.roles.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Master/Roles')->has('directors.digital')->has('directors.wet'));
        $this->actingAs($admin)->post(route('master.roles.positions.store'), [
            'name' => 'Direktur PT', 'rank' => 2, 'roles' => ['gm_sd'],
        ])->assertSessionHasErrors('name');

        $this->assertFalse(ApprovalPosition::where('code', 'direktur_pt')->exists());
    }

    public function test_direktur_pt_note_follows_company_director_access(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('master.roles.index'))
            ->assertInertia(fn (Assert $page) => $page->where('directors.wet', fn (string $codes) => str_contains($codes, 'GHTS')));

        Company::query()->update(['director_has_access' => true]);

        $this->actingAs($admin)->get(route('master.roles.index'))
            ->assertInertia(fn (Assert $page) => $page->where('directors.wet', '')
                ->where('directors.withoutAccount', fn (string $codes) => str_contains($codes, 'GHTS')));

        // Perusahaan dengan Direktur berakses SMART tetapi belum punya akun ditandai di Master Perusahaan.
        $this->actingAs($admin)->get(route('master.companies.index'))
            ->assertInertia(fn (Assert $page) => $page->where('companies', fn ($companies) => collect($companies)
                ->contains(fn (array $company) => $company['directorHasAccess'] && $company['directors'] === [])));
    }

    public function test_master_edit_permission_follows_master_peranan(): void
    {
        $gm = $this->user('gm.sd');

        $this->actingAs($gm)->get(route('master.deviation.index', 'sewa'))->assertForbidden();
        $this->actingAs($gm)->get(route('master.stle.index'))->assertForbidden();

        $this->actingAs($this->user('admin'))->put(route('master.roles.permissions'), [
            'access' => ['gm_sd' => ['sewa' => 'edit', 'stle' => 'view', 'arsip' => 'none']],
        ])->assertSessionHasNoErrors();

        $this->assertSame('edit', MenuPermission::where('menu', 'sewa')->where('role', 'gm_sd')->value('access'));
        $this->actingAs($gm)->get(route('master.deviation.index', 'sewa'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', true));
        $this->actingAs($gm)->get(route('master.stle.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
        $this->actingAs($gm)->post(route('master.stle.store'), ['company_id' => 1, 'value' => 2_200_000, 'effective_from' => now()->toDateString()])->assertForbidden();
        $this->actingAs($gm)->get(route('master.deviation.index', 'ltv'))->assertForbidden();
        $this->actingAs($gm)->get(route('master.roles.index'))->assertForbidden();

        // Akses minimum transaksi approver (Arsip) tetap dipertahankan walau dikirim "none".
        $this->assertSame(MenuCatalog::VIEW, MenuPermission::accessFor($gm->role, 'arsip'));
        $this->actingAs($gm)->get(route('archive.index'))->assertOk();
    }

    public function test_sidebar_separates_master_data_from_admin_features(): void
    {
        // Kelompok menu samping beserta isinya, mis. ['Master' => ['Perusahaan', ...], 'Admin' => [...]].
        $sidebar = fn (string $username) => collect($this->actingAs($this->user($username))->get(route('dashboard'))->assertOk()->inertiaProps('nav.groups'))
            ->mapWithKeys(fn (array $group) => [$group['label'] => array_column($group['items'], 'label')])
            ->all();

        $this->assertSame([
            'Master' => ['Perusahaan', 'Area', 'Cabang', 'Produk Gadai', 'Kategori Jaminan', 'Pinjaman', 'Sewa', 'LTV', 'Biaya Admin', 'STLE', 'HPS'],
            'Admin' => ['Pengguna', 'Peranan', 'Delegasi', 'Log Audit', 'Pengaturan Sistem'],
        ], $sidebar('admin'));

        // Pengawas tanpa fitur Admin: kelompok kedua bernama Pengawasan, tanpa Peranan dan Pengaturan Sistem.
        $audit = $sidebar('audit');
        $this->assertSame(['Master', 'Pengawasan'], array_keys($audit));
        $this->assertSame('STLE', last($audit['Master']));
        $this->assertSame(['Pengguna', 'Delegasi', 'Log Audit'], $audit['Pengawasan']);

        // Pengguna tanpa menu master sama sekali tidak melihat kedua kelompok.
        $this->assertSame([], $sidebar('teller.jnp'));
    }

    public function test_internal_audit_sees_everything_but_cannot_change_or_transact(): void
    {
        $audit = $this->user('audit');

        foreach (['dashboard', 'submissions.index', 'archive.index', 'master.companies.index', 'master.areas.index', 'master.branches.index', 'master.users.index', 'master.stle.index', 'master.delegations.index', 'master.audit.index'] as $route) {
            $this->actingAs($audit)->get(route($route))->assertOk();
        }
        foreach (['pinjaman', 'sewa', 'ltv'] as $type) {
            $this->actingAs($audit)->get(route('master.deviation.index', $type))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', false));
        }

        $this->actingAs($audit)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard')->has('companySummary', Company::count()));
        $this->actingAs($audit)->get(route('master.companies.index'))->assertInertia(fn (Assert $page) => $page->where('canEdit', false));

        $company = Company::where('code', 'GCDA')->first();
        $this->actingAs($audit)->put(route('master.companies.update', $company), ['code' => 'GCDA', 'name' => 'Diubah', 'logo_color' => '#000000'])->assertForbidden();
        $this->actingAs($audit)->post(route('master.areas.store'), ['company_id' => $company->id, 'name' => 'Area Audit'])->assertForbidden();
        $this->actingAs($audit)->get(route('submissions.create'))->assertForbidden();
        $this->actingAs($audit)->get(route('master.roles.index'))->assertForbidden();
        $this->actingAs($audit)->get(route('approvals.index'))->assertForbidden();
    }

    public function test_audit_log_records_menu_views_crud_and_login_without_passwords(): void
    {
        $company = Company::where('code', 'GCDA')->first();

        $this->from(route('login'))->post(route('login.store'), ['username' => 'admin', 'password' => 'salah'])->assertSessionHasErrors('password');
        $this->post(route('login.store'), ['username' => 'admin', 'password' => 'password'], ['REMOTE_ADDR' => '10.1.2.3'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'), ['REMOTE_ADDR' => '10.1.2.3'])->assertOk();
        $this->get(route('master.areas.index'))->assertOk();
        $this->post(route('master.areas.store'), ['company_id' => $company->id, 'name' => 'Area Uji Audit'])->assertSessionHasNoErrors();
        $area = Area::where('name', 'Area Uji Audit')->firstOrFail();
        $this->put(route('master.areas.update', $area), ['company_id' => $company->id, 'name' => 'Area Uji Audit 2'])->assertSessionHasNoErrors();
        $this->delete(route('master.areas.destroy', $area))->assertSessionHasNoErrors();
        $this->post(route('master.areas.store'), ['company_id' => $company->id, 'name' => ''])->assertSessionHasErrors('name');
        $this->postJson(route('submissions.evaluate'), [])->assertUnprocessable();
        $this->post(route('logout'))->assertRedirect(route('login'));

        $logs = AuditLog::orderBy('id')->get();
        $find = fn (AuditAction $action, string $description) => $logs->first(fn (AuditLog $log) => $log->action === $action && $log->description === $description);

        $failed = $logs->first(fn (AuditLog $log) => $log->action === AuditAction::Login && str_starts_with($log->description, 'Gagal masuk'));
        $this->assertSame('admin', $failed->username);
        $this->assertSame(AuditAction::Login, $find(AuditAction::Login, 'Masuk ke aplikasi')->action);
        $this->assertSame('10.1.2.3', $find(AuditAction::Login, 'Masuk ke aplikasi')->ip_address);

        $dashboard = $find(AuditAction::Read, 'Membuka Dashboard');
        $this->assertSame('admin', $dashboard->username);
        $this->assertSame('10.1.2.3', $dashboard->ip_address);
        $this->assertSame('/', $dashboard->url);
        $this->assertNotNull($find(AuditAction::Read, 'Membuka menu Master Area'));

        $created = $find(AuditAction::Create, 'Menambah data Master Area');
        $this->assertSame(['Area', $area->id], [$created->subject_type, $created->subject_id]);
        $this->assertSame('Area Uji Audit', $created->new_values['name']);
        $this->assertNull($created->old_values);

        $updated = $find(AuditAction::Update, 'Mengubah data Master Area: Area Uji Audit');
        $this->assertSame(['name' => 'Area Uji Audit'], $updated->old_values);
        $this->assertSame(['name' => 'Area Uji Audit 2'], $updated->new_values);

        $deleted = $find(AuditAction::Delete, 'Menghapus data Master Area: Area Uji Audit 2');
        $this->assertSame('Area Uji Audit 2', $deleted->old_values['name']);
        $this->assertNull($deleted->new_values);

        $this->assertSame('admin', $find(AuditAction::Logout, 'Keluar dari aplikasi')->username);
        // Simpan yang gagal validasi dan endpoint hitung deviasi tidak dicatat; kata sandi tidak pernah tersimpan.
        $this->assertSame(1, $logs->where('action', AuditAction::Create)->where('username', 'admin')->count());
        $this->assertFalse($logs->contains(fn (AuditLog $log) => str_contains((string) $log->url, 'evaluasi')));
        $this->assertFalse($logs->contains(fn (AuditLog $log) => str_contains(json_encode([$log->old_values, $log->new_values]), 'password')));
        $this->assertFalse($logs->contains(fn (AuditLog $log) => $log->subject_type === 'User' && $log->action === AuditAction::Update));
    }

    public function test_audit_log_page_filters_by_date_and_username_and_exports_excel(): void
    {
        $admin = $this->user('admin');
        AuditLog::forceCreate(['username' => 'teller.jnp', 'description' => 'Membuka menu Arsip', 'action' => AuditAction::Read, 'ip_address' => '10.0.0.7', 'created_at' => now()->subDay()]);
        AuditLog::create(['username' => 'kacab.jnp', 'description' => 'Mengubah data Master Cabang', 'action' => AuditAction::Update, 'subject_type' => 'Branch', 'subject_id' => 9, 'old_values' => ['name' => 'Lama'], 'new_values' => ['name' => 'Baru'], 'ip_address' => '10.0.0.8']);

        $this->actingAs($admin)->get(route('master.audit.index'))->assertOk()
            ->assertSee('Mengubah data Master Cabang')->assertSee('name: Lama')->assertSee('name: Baru')->assertSee('10.0.0.8')
            ->assertDontSee('Membuka menu Arsip')
            ->assertInertia(fn (Assert $page) => $page->where('exportUrl', route('master.audit.export', ['from' => now()->toDateString(), 'to' => '']))->where('today', today()->toDateString()));
        $this->actingAs($admin)->from(route('master.audit.index'))->get(route('master.audit.index', ['from' => today()->addDay()->toDateString(), 'to' => '']))
            ->assertRedirect(route('master.audit.index'))->assertSessionHasErrors(['from' => 'Tanggal mulai tidak boleh melewati hari ini.']);

        $this->actingAs($admin)->get(route('master.audit.index', ['from' => now()->subDay()->toDateString(), 'to' => now()->subDay()->toDateString()]))->assertOk()
            ->assertSee('Membuka menu Arsip')->assertDontSee('Mengubah data Master Cabang');

        $this->actingAs($admin)->get(route('master.audit.index', ['from' => '', 'to' => '', 'username' => 'TELLER']))->assertOk()
            ->assertSee('Membuka menu Arsip')->assertDontSee('Mengubah data Master Cabang');

        $response = $this->actingAs($admin)->get(route('master.audit.export', ['from' => '', 'to' => '', 'username' => 'kacab']));
        $response->assertOk()->assertDownload('log-audit-semua.xlsx');
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('Content-Type'));

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertNotFalse($zip->getFromName('xl/workbook.xml'));
        $zip->close();
        $this->assertStringContainsString('Tanggal dan Waktu', $sheet);
        $this->assertStringContainsString('Mengubah data Master Cabang', $sheet);
        $this->assertStringContainsString('UPDATE', $sheet);
        $this->assertStringContainsString('Cabang #9', $sheet);
        $this->assertStringNotContainsString('Membuka menu Arsip', $sheet);

        $this->actingAs($this->user('audit'))->get(route('master.audit.export'))->assertOk();
        $this->actingAs($this->user('teller.jnp'))->get(route('master.audit.index'))->assertForbidden();
        $this->actingAs($this->user('teller.jnp'))->get(route('master.audit.export'))->assertForbidden();
    }

    public function test_audit_log_filters_by_date_range_and_shows_view_for_opened_menus(): void
    {
        $admin = $this->user('admin');
        AuditLog::forceCreate(['username' => 'teller.jnp', 'description' => 'Log tiga hari lalu', 'action' => AuditAction::Read, 'created_at' => now()->subDays(3)]);
        AuditLog::forceCreate(['username' => 'teller.jnp', 'description' => 'Log kemarin', 'action' => AuditAction::Read, 'created_at' => now()->subDay()]);
        AuditLog::forceCreate(['username' => 'teller.jnp', 'description' => 'Log hari ini', 'action' => AuditAction::Read, 'created_at' => now()]);
        $threeDaysAgo = now()->subDays(3)->toDateString();
        $yesterday = now()->subDay()->toDateString();

        // Mulai dari saja: sejak tanggal itu sampai sekarang.
        $this->actingAs($admin)->get(route('master.audit.index', ['from' => $yesterday, 'to' => '']))->assertOk()
            ->assertSee('Log kemarin')->assertSee('Log hari ini')->assertDontSee('Log tiga hari lalu')
            ->assertSee('mulai '.tanggal($yesterday, false));

        // Mulai dari dan sampai dengan.
        $this->actingAs($admin)->get(route('master.audit.index', ['from' => $threeDaysAgo, 'to' => $yesterday]))->assertOk()
            ->assertSee('Log tiga hari lalu')->assertSee('Log kemarin')->assertDontSee('Log hari ini')
            ->assertSee(tanggal($threeDaysAgo, false).' s/d '.tanggal($yesterday, false));

        // Sampai dengan lebih awal dari mulai: ditukar otomatis.
        $this->actingAs($admin)->get(route('master.audit.index', ['from' => $yesterday, 'to' => $threeDaysAgo]))->assertOk()
            ->assertSee('Log tiga hari lalu')->assertSee('Log kemarin')->assertDontSee('Log hari ini');

        // Tanpa tanggal sama sekali: seluruh kejadian. Membuka menu ditampilkan sebagai VIEW.
        $this->actingAs($admin)->get(route('master.audit.index', ['from' => '', 'to' => '']))->assertOk()
            ->assertSee('Log tiga hari lalu')->assertSee('Log kemarin')->assertSee('Log hari ini')
            ->assertSee('semua tanggal')
            ->assertSee('VIEW')->assertDontSee('READ')
            ->assertInertia(fn (Assert $page) => $page->where('filters.from', '')->where('filters.to', ''));

        $this->actingAs($admin)->get(route('master.audit.export', ['from' => $threeDaysAgo, 'to' => $yesterday]))
            ->assertOk()->assertDownload('log-audit-'.str_replace('-', '', $threeDaysAgo).'-'.str_replace('-', '', $yesterday).'.xlsx');
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
