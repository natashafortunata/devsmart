<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_settings_page_has_profile_and_password_menus(): void
    {
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kelola profil dan pengaturan akun Anda')
            ->assertSee(route('profile.password.edit'), false)
            ->assertSeeInOrder(['Informasi profil', 'name="name"', 'Username', 'Simpan', 'Tanda tangan', 'name="signature_file"'], false)
            ->assertDontSee('Ubah kata sandi');

        $this->actingAs($kacab)->get(route('profile.password.edit'))
            ->assertOk()
            ->assertSee(route('profile.edit'), false)
            ->assertSeeInOrder(['Ubah kata sandi', 'Kata sandi saat ini', 'Kata sandi baru', 'Ulangi kata sandi baru'])
            ->assertDontSee('Informasi profil');
    }

    public function test_user_changes_own_name_which_is_saved_to_the_user_record(): void
    {
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->from(route('profile.edit'))->put(route('profile.update'), ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
        $this->actingAs($kacab)->from(route('profile.edit'))->put(route('profile.update'), ['name' => str_repeat('a', 256)])
            ->assertSessionHasErrors('name');

        $this->actingAs($kacab)->put(route('profile.update'), ['name' => '  Suharto Wibowo  ', 'username' => 'diganti', 'role' => 'admin'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success', 'Profil berhasil disimpan.');

        $kacab->refresh();
        $this->assertSame('Suharto Wibowo', $kacab->name);
        $this->assertSame('kacab.jnp', $kacab->username);
        $this->assertSame('kepala_cabang', $kacab->role->value);

        $this->actingAs($kacab)->get(route('profile.edit'))->assertSee('value="Suharto Wibowo"', false);
        $this->actingAs($this->user('admin'))->get(route('master.users.index'))->assertSee('Suharto Wibowo');

        $log = AuditLog::where('description', 'Mengubah nama di menu Profil')->where('action', AuditAction::Update)->firstOrFail();
        $this->assertSame('User', $log->subject_type);
        $this->assertSame($kacab->id, $log->subject_id);
        $this->assertSame('Suharto Wibowo', $log->new_values['name']);
    }

    public function test_temporary_password_user_is_sent_to_password_menu_before_changing_profile(): void
    {
        $kacab = $this->user('kacab.jnp');
        $kacab->forceFill(['must_change_password' => true])->save();
        $name = $kacab->name;

        $this->actingAs($kacab)->put(route('profile.update'), ['name' => 'Nama Baru'])->assertRedirect(route('profile.password.edit'));
        $this->assertSame($name, $kacab->fresh()->name);

        $this->actingAs($kacab)->get(route('profile.edit'))->assertOk()->assertSee(route('profile.password.edit'), false);
        $this->actingAs($kacab)->get(route('profile.password.edit'))->assertOk()->assertSee('Ganti kata sandi sementara');
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
