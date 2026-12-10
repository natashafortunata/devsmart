<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_settings_page_has_profile_signature_and_password_menus(): void
    {
        $kacab = $this->user('kacab.jnp');

        // Menu akun di pojok kanan atas bernama Pengaturan.
        $this->actingAs($kacab)->get(route('dashboard'))
            ->assertSee('>Pengaturan</a>', false)
            ->assertDontSee('Profil &amp; kata sandi', false);

        $menus = ['aria-label="Menu pengaturan"', 'href="'.route('profile.edit').'"', 'Profil', 'href="'.route('profile.signature.edit').'"', 'Tanda Tangan', 'href="'.route('profile.password.edit').'"', 'Kata Sandi'];

        $this->actingAs($kacab)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kelola profil dan pengaturan akun Anda')
            ->assertSeeInOrder($menus, false)
            ->assertSeeInOrder(['Informasi profil', 'name="name"', 'Username', 'Simpan'], false)
            ->assertDontSee('name="signature_file"', false)
            ->assertDontSee('Ubah kata sandi');

        $this->actingAs($kacab)->get(route('profile.signature.edit'))
            ->assertOk()
            ->assertSeeInOrder($menus, false)
            ->assertSeeInOrder(['Tanda tangan', 'Belum ada tanda tangan tersimpan', 'name="signature_file"', 'Simpan tanda tangan'], false)
            ->assertDontSee('Informasi profil')
            ->assertDontSee('Ubah kata sandi');

        $this->actingAs($kacab)->get(route('profile.password.edit'))
            ->assertOk()
            ->assertSeeInOrder($menus, false)
            ->assertSeeInOrder(['Ubah kata sandi', 'Kata sandi saat ini', 'Kata sandi baru', 'Ulangi kata sandi baru'])
            ->assertDontSee('Informasi profil')
            ->assertDontSee('name="signature_file"', false);
    }

    public function test_signature_upload_returns_to_signature_menu(): void
    {
        Storage::fake();
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->from(route('profile.signature.edit'))
            ->post(route('profile.signature'), ['signature_file' => UploadedFile::fake()->image('ttd.png', 300, 120)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.signature.edit'))
            ->assertSessionHas('success', 'Tanda tangan tersimpan diperbarui.');

        $this->assertNotNull($kacab->fresh()->signature_path);
        $this->actingAs($kacab)->get(route('profile.signature.edit'))
            ->assertSee('alt="Tanda tangan tersimpan"', false)
            ->assertSee('Ganti tanda tangan');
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
