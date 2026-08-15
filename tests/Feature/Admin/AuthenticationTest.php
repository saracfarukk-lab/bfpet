<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_reachable(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Panel Girişi', false);
    }

    public function test_login_page_is_not_indexable(): void
    {
        $this->get(route('admin.login'))
            ->assertSee('noindex, nofollow', false);
    }

    public function test_user_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->superAdmin()->create(['password' => 'gizli-parola-2026']);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'gizli-parola-2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->refresh()->last_login_at);
    }

    public function test_successful_login_is_written_to_the_activity_log(): void
    {
        $user = User::factory()->superAdmin()->create(['password' => 'gizli-parola-2026']);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'gizli-parola-2026',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'event' => 'auth.login',
            'user_id' => $user->id,
        ]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->superAdmin()->create(['password' => 'gizli-parola-2026']);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'yanlis-parola',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, ActivityLog::query()->where('event', 'auth.failed')->count());
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->superAdmin()->create(['password' => 'gizli-parola-2026']);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'gizli-parola-2026',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        RateLimiter::clear('probe@kosargrup.com|127.0.0.1');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login.store'), [
                'email' => 'probe@kosargrup.com',
                'password' => 'yanlis-parola',
            ]);
        }

        $this->post(route('admin.login.store'), [
            'email' => 'probe@kosargrup.com',
            'password' => 'yanlis-parola',
        ])->assertSessionHasErrorsIn('default', ['email']);

        $this->assertStringContainsString(
            'Çok fazla deneme',
            (string) session('errors')->first('email'),
        );
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }

    public function test_session_of_a_deactivated_user_is_terminated(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_no_public_registration_route_exists(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/yonetim/kayit')->assertNotFound();
    }
}
