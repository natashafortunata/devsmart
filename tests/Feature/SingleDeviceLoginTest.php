<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SingleDeviceSession;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Satu akun hanya dapat dipakai di satu perangkat: login terbaru berlaku, perangkat lama dikeluarkan dengan popup.
 */
class SingleDeviceLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_logging_in_on_a_second_device_logs_out_the_first_device_with_a_popup(): void
    {
        $user = $this->user('kacab.jnp');

        // Perangkat pertama (mis. desktop) masuk.
        $this->login('kacab.jnp')->assertRedirect(route('dashboard'));
        $firstDevice = session(SingleDeviceSession::SESSION_KEY);
        $this->assertSame($user->fresh()->active_device_token, $firstDevice[$user->id]);

        // Perangkat kedua (mis. ponsel) masuk dengan akun yang sama.
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->login('kacab.jnp')->assertRedirect(route('dashboard'));
        $secondDevice = session(SingleDeviceSession::SESSION_KEY);
        $this->assertNotSame($firstDevice[$user->id], $secondDevice[$user->id]);
        $this->get(route('dashboard'))->assertOk();

        // Perangkat pertama membuka halaman lagi: dikeluarkan otomatis.
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->actingAs($user)->withSession([SingleDeviceSession::SESSION_KEY => $firstDevice])
            ->get(route('submissions.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas(SingleDeviceSession::FLASH_KEY, true);
        $this->assertGuest();

        $this->get(route('login'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login')
                ->where('flash.deviceConflict', fn (?string $message) => str_contains((string) $message, 'SMART tidak dapat diakses di 2 perangkat sekaligus')));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => AuditAction::Logout->value,
            'description' => 'Keluar otomatis: akun masuk di perangkat lain',
        ]);

        // Token perangkat tidak pernah tercatat di log audit.
        $this->assertSame(0, AuditLog::where('new_values', 'like', '%active_device_token%')->count());
    }

    public function test_background_checks_tell_the_old_device_to_show_the_popup(): void
    {
        $user = $this->user('teller.jnp');
        $this->login('teller.jnp');
        $this->getJson(route('session.device'))->assertOk()->assertJson(['active' => true]);

        $user->forceFill(['active_device_token' => 'token-perangkat-lain'])->save();
        $this->app['auth']->forgetGuards();

        $this->getJson(route('session.device'))
            ->assertUnauthorized()
            ->assertJson(['reason' => 'other_device', 'redirect' => route('login')]);
        $this->assertGuest();
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('flash.deviceConflict', fn (?string $message) => $message !== null));
    }

    public function test_heartbeat_from_the_old_device_is_rejected_with_the_device_reason(): void
    {
        $user = $this->user('teller.jnp');
        $this->login('teller.jnp');
        $user->forceFill(['active_device_token' => 'token-perangkat-lain'])->save();
        $this->app['auth']->forgetGuards();

        $this->postJson(route('session.heartbeat'))
            ->assertUnauthorized()
            ->assertJson(['reason' => 'other_device']);
    }

    public function test_device_check_is_not_recorded_and_does_not_count_as_activity(): void
    {
        $this->login('teller.jnp');
        $before = AuditLog::count();

        $this->getJson(route('session.device'))->assertOk();

        $this->assertSame($before, AuditLog::count());
    }

    public function test_logging_out_releases_the_device_and_the_page_without_conflict_shows_no_popup(): void
    {
        $this->login('kacab.jnp');
        $this->assertNotNull($this->user('kacab.jnp')->active_device_token);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->assertNull($this->user('kacab.jnp')->active_device_token);
        $this->get(route('login'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('flash.deviceConflict', null));
    }

    public function test_session_from_before_this_feature_adopts_the_device_when_none_is_active(): void
    {
        $user = $this->user('kacab.jnp');
        $this->assertNull($user->active_device_token);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertNotNull($user->fresh()->active_device_token);
        $this->get(route('submissions.index'))->assertOk();
    }

    private function login(string $username): TestResponse
    {
        return $this->post(route('login.store'), ['username' => $username, 'password' => 'password']);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
