<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SessionExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_protected_pages(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/account/security')->assertRedirect(route('login'));
    }

    public function test_expired_session_requires_signing_in_again(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        // Simulate the session expiring on the server: the stored login is gone.
        Auth::guard('web')->logout();
        $this->app['session.store']->flush();

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_session_lifetime_is_enforced_by_the_session_store(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123']);
        $this->assertAuthenticated();

        $handler = $this->app['session.store']->getHandler();
        $id = $this->app['session.store']->getId();
        $this->assertNotSame('', $handler->read($id));

        // After the configured lifetime the stored session (and the login in it) is discarded.
        $this->travel(config('session.lifetime') + 1)->minutes();
        $this->assertSame('', $handler->read($id));
    }

    public function test_expired_csrf_token_redirects_to_login_with_message(): void
    {
        $user = User::factory()->create();

        // Real CSRF checking is disabled in tests by default; re-enable for this request.
        $this->app->instance('env', 'local');

        $response = $this->call('POST', '/login', ['email' => $user->email, 'password' => 'Password123', '_token' => 'stale-token']);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', __('auth.session_expired'));
        $this->assertGuest();
    }
}
