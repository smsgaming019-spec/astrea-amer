<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_in_english_and_arabic(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee('dir="ltr"', false);

        $this->withSession(['locale' => 'ar'])->get('/login')->assertOk()
            ->assertSee('تسجيل الدخول')->assertSee('dir="rtl"', false);
    }

    public function test_owner_logs_in_and_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->owner()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123'])
            ->assertRedirect(route('dashboard.home'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertTrue(AuditLog::where('action', 'auth.login')->where('actor_user_id', $user->id)->exists());
    }

    public function test_staff_logs_in_and_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->staff()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123'])
            ->assertRedirect(route('dashboard.home'));
    }

    public function test_super_admin_with_two_factor_is_challenged_then_reaches_admin(): void
    {
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();

        $this->post('/login', ['email' => $admin->email, 'password' => 'Password123'])
            ->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $code = app(\PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp('JBSWY3DPEHPK3PXP');

        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect(route('admin.home'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_wrong_two_factor_code_is_rejected(): void
    {
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();

        $this->post('/login', ['email' => $admin->email, 'password' => 'Password123']);
        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
    }

    public function test_intended_url_of_another_role_is_ignored(): void
    {
        $user = User::factory()->owner()->create();

        $this->get('/admin')->assertRedirect(route('login'));
        $this->post('/login', ['email' => $user->email, 'password' => 'Password123'])
            ->assertRedirect(route('dashboard.home'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect('/login')->assertSessionHasErrors(['email' => __('auth.failed')]);

        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'auth.login_failed')->exists());
    }

    public function test_unknown_email_is_rejected_with_same_message(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_attempts(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_remember_me_sets_a_remember_cookie(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'Password123', 'remember' => '1']);

        $cookie = collect($response->headers->getCookies())->first(fn ($c) => str_starts_with($c->getName(), 'remember_web_'));
        $this->assertNotNull($cookie);
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_logout_ends_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'auth.logout')->exists());
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        // No registration route exists; /register only hits the public-page GET route, so POST is refused (405).
        $status = $this->post('/register', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'Password123', 'password_confirmation' => 'Password123'])->status();
        $this->assertContains($status, [404, 405]);
        $this->assertNull(\App\Models\User::where('email', 'x@example.com')->first());
    }
}
