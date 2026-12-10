<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class IdleTimeoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_admin_sets_idle_timeout_which_defaults_to_five_minutes(): void
    {
        $admin = $this->user('admin');
        $this->assertSame(5, AppSetting::idleTimeoutMinutes());

        $this->actingAs($admin)->get(route('master.settings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Master/Settings')->where('idleTimeoutMinutes', 5));

        $this->actingAs($admin)->from(route('master.settings.index'))
            ->put(route('master.settings.update'), ['idle_timeout_minutes' => 0])
            ->assertSessionHasErrors('idle_timeout_minutes');
        $this->actingAs($admin)->from(route('master.settings.index'))
            ->put(route('master.settings.update'), ['idle_timeout_minutes' => AppSetting::maxIdleTimeoutMinutes() + 1])
            ->assertSessionHasErrors('idle_timeout_minutes');

        $this->actingAs($admin)->from(route('master.settings.index'))
            ->put(route('master.settings.update'), ['idle_timeout_minutes' => 15])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('master.settings.index'));

        $this->assertSame(15, AppSetting::idleTimeoutMinutes());
        $this->assertDatabaseHas('audit_logs', [
            'subject_type' => 'AppSetting',
            'action' => AuditAction::Create->value,
            'description' => 'Mengubah Pengaturan Sistem',
        ]);
    }

    public function test_only_admin_opens_system_settings(): void
    {
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->get(route('master.settings.index'))->assertForbidden();
        $this->actingAs($kacab)->put(route('master.settings.update'), ['idle_timeout_minutes' => 60])->assertForbidden();
        $this->actingAs($kacab)->get(route('dashboard'))->assertOk()->assertDontSee('Pengaturan Sistem');
        $this->assertSame(AppSetting::DEFAULT_IDLE_TIMEOUT_MINUTES, AppSetting::idleTimeoutMinutes());
    }

    public function test_every_page_carries_the_idle_timer_and_warning(): void
    {
        $this->actingAs($this->user('kacab.jnp'))->get(route('submissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('idle.timeoutMinutes', 5)
                ->where('idle.timeoutSeconds', 300)
                ->where('idle.heartbeatUrl', route('session.heartbeat'))
                ->where('idle.expiredUrl', route('session.expired')));
    }

    public function test_idle_user_is_sent_back_to_login_on_any_menu(): void
    {
        $kacab = $this->user('kacab.jnp');

        $this->actingAs($kacab)->get(route('dashboard'))->assertOk();
        $this->travel(4)->minutes();
        $this->get(route('submissions.index'))->assertOk();

        $this->travel(7)->minutes();
        $this->get(route('archive.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sesi Anda berakhir karena tidak ada aktivitas selama 5 menit. Silakan masuk kembali.');
        $this->assertGuest();

        $this->get(route('login'))->assertOk()->assertSee('Sesi Anda berakhir karena tidak ada aktivitas selama 5 menit.');
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $kacab->id,
            'action' => AuditAction::Logout->value,
            'description' => 'Keluar otomatis: tidak ada aktivitas selama 5 menit',
        ]);
    }

    public function test_timeout_follows_the_duration_set_by_admin(): void
    {
        AppSetting::put(AppSetting::IDLE_TIMEOUT_MINUTES, '15');

        $this->actingAs($this->user('kacab.jnp'))->get(route('dashboard'))->assertOk();
        $this->travel(12)->minutes();
        $this->get(route('dashboard'))->assertOk();

        $this->travel(17)->minutes();
        $this->get(route('dashboard'))->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sesi Anda berakhir karena tidak ada aktivitas selama 15 menit. Silakan masuk kembali.');
        $this->assertGuest();
    }

    public function test_heartbeat_keeps_an_active_user_signed_in_without_audit_noise(): void
    {
        $this->actingAs($this->user('kacab.jnp'))->get(route('dashboard'))->assertOk();

        foreach (range(1, 3) as $minute) {
            $this->travel(4)->minutes();
            $this->postJson(route('session.heartbeat'))->assertOk()->assertJson(['timeout_seconds' => 300]);
        }
        $this->get(route('dashboard'))->assertOk();
        $this->assertSame(0, AuditLog::where('url', '/sesi/aktif')->count());

        $this->travel(7)->minutes();
        $this->postJson(route('session.heartbeat'))->assertUnauthorized()->assertJson(['redirect' => route('login')]);
        $this->assertGuest();
    }

    public function test_browser_expiry_report_logs_out_only_when_server_agrees(): void
    {
        $this->actingAs($this->user('kacab.jnp'))->get(route('dashboard'))->assertOk();

        // Aktif di tab lain baru 1 menit lalu: laporan tab yang idle tidak mengeluarkan pengguna.
        $this->travel(1)->minutes();
        $this->from(route('submissions.index'))->get(route('session.expired'))->assertRedirect(route('submissions.index'));
        $this->assertAuthenticated();

        $this->travel(4)->minutes();
        $this->get(route('session.expired'))->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Sesi Anda berakhir karena tidak ada aktivitas selama 5 menit. Silakan masuk kembali.');
        $this->assertGuest();

        // Tab lain yang menyusul melapor setelah sesi berakhir tetap diarahkan ke login.
        $this->get(route('session.expired'))->assertRedirect(route('login'));
    }

    public function test_idle_time_is_tracked_per_signed_in_user(): void
    {
        $this->actingAs($this->user('kacab.jnp'))->get(route('dashboard'))->assertOk();
        $this->travel(10)->minutes();

        // Masuk sebagai pengguna lain (sesi baru) tidak mewarisi waktu idle pengguna sebelumnya.
        $this->actingAs($this->user('admin'))->get(route('dashboard'))->assertOk();
        $this->assertAuthenticated();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
