<?php

namespace Tests\Feature;

use App\Models\ApprovalPosition;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\LtvLimit;
use App\Models\MasterPermission;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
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
    }

    public function test_areas_and_branches_are_managed_separately(): void
    {
        $admin = $this->user('admin');
        $company = Company::where('code', 'GHTS')->first();

        $this->actingAs($admin)->get(route('master.areas.index'))->assertOk()->assertSee('GHTS Jeneponto');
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

    public function test_master_edit_permission_follows_master_peranan(): void
    {
        $gm = $this->user('gm.sd');

        $this->actingAs($gm)->get(route('master.deviation.index', 'sewa'))->assertForbidden();
        $this->actingAs($gm)->get(route('master.stle.index'))->assertForbidden();

        $this->actingAs($this->user('admin'))->put(route('master.roles.permissions'), [
            'permissions' => ['sewa' => ['gm_sd'], 'stle' => ['gm_sd']],
        ])->assertSessionHasNoErrors();

        $this->assertTrue(MasterPermission::where('master', 'sewa')->where('role', 'gm_sd')->exists());
        $this->actingAs($gm)->get(route('master.deviation.index', 'sewa'))->assertOk();
        $this->actingAs($gm)->get(route('master.stle.index'))->assertOk();
        $this->actingAs($gm)->get(route('master.deviation.index', 'ltv'))->assertForbidden();
        $this->actingAs($gm)->get(route('master.roles.index'))->assertForbidden();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
