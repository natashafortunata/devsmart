<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'Gadai#Aman2026';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_new_password_must_meet_every_criterion(): void
    {
        $kacab = $this->user('kacab.jnp');
        $change = fn (string $current, string $password, ?string $confirmation = null) => $this->actingAs($kacab)
            ->from(route('profile.password.edit'))
            ->put(route('profile.password'), ['current_password' => $current, 'password' => $password, 'password_confirmation' => $confirmation ?? $password]);

        $change('password', 'Ab1!')->assertSessionHasErrors(['password' => 'Kata sandi baru minimal 8 karakter.']);
        $change('password', 'gadaiaman2026')->assertSessionHasErrors(['password' => 'Kata sandi baru wajib kombinasi huruf, angka, dan simbol (mis. ~ ! * @ , . /).']);
        $change('password', 'gadai#aman2026')->assertSessionHasErrors(['password' => 'Kata sandi baru wajib mengandung minimal 1 huruf besar (A–Z).']);
        $change('password', 'Suharto#2026')->assertSessionHasErrors(['password' => 'Kata sandi baru tidak boleh memakai informasi pribadi seperti nama atau username.']);
        $change('password', 'Kacab.jnp#2026')->assertSessionHasErrors(['password' => 'Kata sandi baru tidak boleh memakai informasi pribadi seperti nama atau username.']);
        $change('password', self::NEW_PASSWORD, 'Gadai#Aman2025')->assertSessionHasErrors(['password' => 'Konfirmasi kata sandi baru tidak sama dengan kata sandi baru.']);
        $change('salah', self::NEW_PASSWORD)->assertSessionHasErrors(['current_password' => 'Kata sandi saat ini salah.']);
        $this->assertTrue(Hash::check('password', $kacab->fresh()->password));

        $change('password', self::NEW_PASSWORD)->assertSessionHasNoErrors()->assertRedirect(route('profile.password.edit'));
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $kacab->fresh()->password));
        $this->assertNotNull($kacab->fresh()->password_changed_at);

        // Kata sandi baru tidak boleh sama dengan kata sandi sebelumnya.
        $change(self::NEW_PASSWORD, self::NEW_PASSWORD)->assertSessionHasErrors(['password' => 'Kata sandi baru tidak boleh sama dengan kata sandi sebelumnya.']);
    }

    public function test_password_change_notifies_user_and_is_logged_masked_for_administrator_only(): void
    {
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->put(route('profile.password'), [
            'current_password' => 'password', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasNoErrors();

        $notification = $kacab->fresh()->notifications()->first();
        $this->assertSame(PasswordChangedNotification::class, $notification->type);
        $this->assertSame('Kata sandi berhasil diubah', $notification->data['title']);
        $this->actingAs($kacab)->get(route('profile.password.edit'))->assertSee('Kata sandi berhasil diubah');

        $log = AuditLog::where('description', 'Mengganti kata sandi')->where('action', AuditAction::Update)->firstOrFail();
        $this->assertTrue($log->admin_only);
        $this->assertSame('*****', $log->old_values['password']);
        $this->assertSame('*****', $log->new_values['password']);
        $this->assertFalse(AuditLog::all()->contains(fn (AuditLog $entry) => str_contains(json_encode([$entry->old_values, $entry->new_values]), self::NEW_PASSWORD)
            || str_contains(json_encode([$entry->old_values, $entry->new_values]), '$2y$')));

        // Hanya Administrator yang melihat log perubahan kata sandi (termasuk saat unduh Excel).
        $this->actingAs($this->user('admin'))->get(route('master.audit.index'))->assertSee('Mengganti kata sandi')
            ->assertInertia(fn (Assert $page) => $page->where('logs.data', fn ($logs) => collect($logs)->contains(fn (array $log) => $log['description'] === 'Mengganti kata sandi' && $log['adminOnly'])));
        $this->actingAs($this->user('audit'))->get(route('master.audit.index'))->assertOk()->assertDontSee('Mengganti kata sandi');
    }

    public function test_temporary_password_from_admin_must_be_changed_on_first_login(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('master.users.store'), [
            'name' => 'Rina Teller', 'username' => 'rina.jnp', 'role' => 'teller', 'password' => 'sementara123',
        ])->assertSessionHasNoErrors();
        $rina = $this->user('rina.jnp');
        $this->assertTrue($rina->must_change_password);
        auth()->logout();

        $this->post(route('login.store'), ['username' => 'rina.jnp', 'password' => 'sementara123'])->assertRedirect();
        $this->get(route('dashboard'))->assertRedirect(route('profile.password.edit'));
        $this->get(route('submissions.index'))->assertRedirect(route('profile.password.edit'));
        $this->get(route('profile.password.edit'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('user.mustChangePassword', true));

        $this->put(route('profile.password'), [
            'current_password' => 'sementara123', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($rina->fresh()->must_change_password);
        $this->get(route('dashboard'))->assertOk();

        // Reset oleh Admin: kembali menjadi kata sandi sementara dan pengguna diberi notifikasi.
        $this->actingAs($admin)->put(route('master.users.update', $rina), [
            'name' => $rina->name, 'username' => $rina->username, 'role' => 'teller', 'password' => 'sementara456', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertTrue($rina->fresh()->must_change_password);
        $this->assertTrue($rina->fresh()->notifications->contains(fn ($notification) => $notification->data['title'] === 'Kata sandi direset Admin'));
        $this->assertTrue(AuditLog::where('subject_type', 'User')->where('subject_id', $rina->id)->where('action', AuditAction::Update)->where('admin_only', true)->exists());
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        $admin = $this->user('admin');
        $rina = ['name' => 'Rina Teller', 'username' => 'rina.jnp', 'role' => 'teller'];

        // Kata sandi sementara terlalu pendek saat Admin mereset (dialog Ubah Pengguna).
        $this->actingAs($admin)->post(route('master.users.store'), $rina + ['password' => 'sementara123'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('master.users.update', $this->user('rina.jnp')), $rina + ['password' => 'pendek', 'is_active' => 1])
            ->assertSessionHasErrors(['password' => 'Kata sandi minimal 8 karakter.']);

        // Pesan bawaan lain juga berbahasa Indonesia, dengan nama isian dari controller.
        $this->actingAs($admin)->post(route('master.users.store'), ['name' => '', 'username' => 'rina.jnp', 'role' => 'teller', 'password' => 'sementara123'])
            ->assertSessionHasErrors(['name' => 'Nama wajib diisi.', 'username' => 'Username sudah dipakai.']);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
