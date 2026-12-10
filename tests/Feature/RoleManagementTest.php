<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\MenuPermission;
use App\Models\RoleDefinition;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_role_list_tab_shows_every_built_in_role(): void
    {
        $page = $this->actingAs($this->user('admin'))->get(route('master.roles.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Master/Roles')->where('storeRoleUrl', route('master.roles.store')));

        foreach (Role::cases() as $role) {
            $page->assertSee($role->defaultLabel());
        }

        $this->assertSame(count(Role::cases()), RoleDefinition::where('is_system', true)->count());
    }

    public function test_admin_renames_built_in_role_and_new_name_is_used_everywhere(): void
    {
        $admin = $this->user('admin');
        $teller = RoleDefinition::where('code', Role::Teller->value)->firstOrFail();

        $this->actingAs($admin)->put(route('master.roles.update', $teller), ['name' => 'Kasir', 'base_role' => 'admin'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('master.roles.index', ['tab' => 'peran']));

        $teller->refresh();
        $this->assertSame('Kasir', $teller->name);
        $this->assertSame(Role::Teller, $teller->base_role);
        $this->assertSame('Kasir', Role::Teller->label());
        $this->assertSame('Teller', Role::Teller->defaultLabel());
        $this->assertTrue(AuditLog::where('subject_type', 'RoleDefinition')->where('subject_id', $teller->id)->where('action', AuditAction::Update)->exists());

        $this->actingAs($admin)->get(route('master.roles.index'))->assertSee('Kasir')->assertSee('Nama bawaan: Teller');
        $this->actingAs($admin)->get(route('master.users.index'))->assertSee('Kasir');
        $this->actingAs($this->user('teller.jnp'))->get(route('profile.edit'))->assertSee('Kasir');

        // Nama tidak boleh sama dengan peran lain dan peran bawaan tidak dapat dihapus.
        $this->actingAs($admin)->put(route('master.roles.update', $teller), ['name' => 'kepala cabang'])->assertSessionHasErrors('name');
        $this->actingAs($admin)->delete(route('master.roles.destroy', $teller))->assertStatus(422);
    }

    public function test_admin_adds_role_that_follows_base_role_with_its_own_menu_access(): void
    {
        $admin = $this->user('admin');
        MenuPermission::create(['menu' => 'sewa', 'role' => Role::GmSalesDistribution->value, 'access' => 'view']);

        $this->actingAs($admin)->post(route('master.roles.store'), ['name' => ''])->assertSessionHasErrors(['name', 'base_role']);
        $this->actingAs($admin)->post(route('master.roles.store'), ['name' => 'Admin Kedua', 'base_role' => 'admin'])->assertSessionHasErrors('base_role');

        $this->actingAs($admin)->post(route('master.roles.store'), ['name' => 'GM Operasional', 'base_role' => Role::GmSalesDistribution->value])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('master.roles.index', ['tab' => 'peran']));

        $definition = RoleDefinition::where('name', 'GM Operasional')->firstOrFail();
        $this->assertFalse($definition->is_system);
        $this->assertSame(Role::GmSalesDistribution, $definition->base_role);
        $this->assertStringStartsWith(RoleDefinition::CUSTOM_CODE_PREFIX, $definition->code);
        $this->assertSame('view', MenuPermission::where('role', $definition->code)->where('menu', 'sewa')->value('access'), 'Hak akses awal disalin dari peran dasar.');

        $this->actingAs($admin)->get(route('master.roles.index'))
            ->assertSee('GM Operasional')
            ->assertInertia(fn (Assert $page) => $page->where('roles', fn ($roles) => collect($roles)->contains(fn (array $role) => $role['code'] === $definition->code
                && ! $role['isSystem'] && $role['baseLabel'] === Role::GmSalesDistribution->label() && $role['access']['sewa'] === 'view')));
        $this->actingAs($admin)->get(route('master.users.create'))
            ->assertJsonFragment(['value' => $definition->code, 'label' => 'GM Operasional (mengikuti '.Role::GmSalesDistribution->label().')']);

        // Pengguna dengan peran baru disimpan sebagai peran dasarnya dan bertaut ke peran baru.
        $this->actingAs($admin)->post(route('master.users.store'), [
            'name' => 'Budi Operasional', 'username' => 'budi.ops', 'role' => $definition->code, 'password' => 'rahasia123',
        ])->assertSessionHasNoErrors();
        $user = $this->user('budi.ops');
        $this->assertSame(Role::GmSalesDistribution, $user->role);
        $this->assertTrue($user->roleDefinition->is($definition));
        $this->assertSame('GM Operasional', $user->roleLabel());
        $this->actingAs($admin)->get(route('master.users.edit', $user))->assertJsonPath('user.role', $definition->code);
        $this->actingAs($admin)->get(route('master.users.index', ['role' => $definition->code]))->assertSee('Budi Operasional')->assertDontSee('gm.sd');

        // Hak akses menu peran baru terpisah dari peran dasarnya.
        $user->forceFill(['must_change_password' => false])->save();
        $this->actingAs($admin)->put(route('master.roles.permissions'), [
            'access' => [$definition->code => ['sewa' => 'edit'], Role::GmSalesDistribution->value => ['sewa' => 'none']],
        ])->assertSessionHasNoErrors();
        $this->actingAs($user)->get(route('master.deviation.index', 'sewa'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canEdit', true));
        $this->actingAs($this->user('gm.sd'))->get(route('master.deviation.index', 'sewa'))->assertForbidden();

        // Peran yang masih dipakai tidak dapat dihapus; setelah tidak dipakai, hapus beserta hak aksesnya.
        $this->actingAs($admin)->delete(route('master.roles.destroy', $definition))->assertStatus(422);
        $this->actingAs($admin)->put(route('master.users.update', $user), [
            'name' => $user->name, 'username' => $user->username, 'role' => Role::GmSalesDistribution->value, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->role_definition_id);
        $this->actingAs($admin)->delete(route('master.roles.destroy', $definition))->assertRedirect();
        $this->assertModelMissing($definition);
        $this->assertFalse(MenuPermission::where('role', $definition->code)->exists());
    }

    public function test_changing_base_role_of_added_role_moves_its_users(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('master.roles.store'), ['name' => 'Staf Pusat', 'base_role' => Role::UserPusat->value]);
        $definition = RoleDefinition::where('name', 'Staf Pusat')->firstOrFail();
        $this->actingAs($admin)->post(route('master.users.store'), [
            'name' => 'Sari Pusat', 'username' => 'sari.pusat', 'role' => $definition->code, 'password' => 'rahasia123',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->put(route('master.roles.update', $definition), ['name' => 'Staf Audit', 'base_role' => Role::InternalAudit->value])
            ->assertSessionHasNoErrors();

        $this->assertSame('Staf Audit', $definition->fresh()->name);
        $this->assertSame(Role::InternalAudit, $this->user('sari.pusat')->role);
    }

    public function test_only_admin_manages_roles(): void
    {
        $definition = RoleDefinition::where('code', Role::Teller->value)->firstOrFail();

        $this->actingAs($this->user('audit'))->post(route('master.roles.store'), ['name' => 'X', 'base_role' => 'teller'])->assertForbidden();
        $this->actingAs($this->user('audit'))->put(route('master.roles.update', $definition), ['name' => 'X'])->assertForbidden();
        $this->assertSame('Teller', $definition->fresh()->name);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
