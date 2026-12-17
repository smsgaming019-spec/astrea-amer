<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\InitialPasswordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InitialPasswordSetupTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFrom(string $url): string
    {
        return basename(parse_url($url, PHP_URL_PATH));
    }

    public function test_command_creates_super_admin_without_usable_password(): void
    {
        $this->artisan('astrea:create-super-admin', ['--email' => 'Admin@Example.com', '--name' => 'Owner'])
            ->expectsOutputToContain('/setup-password/')
            ->assertSuccessful();

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame(Role::SuperAdmin, $admin->role);
        $this->assertNull($admin->business_id);
        $this->assertTrue($admin->must_set_password);
        $this->assertTrue(AuditLog::where('action', 'super_admin.created')->exists());

        // It cannot sign in until the password is set through the one-time link.
        $this->post('/login', ['email' => 'admin@example.com', 'password' => ''])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_command_rejects_duplicate_and_invalid_email(): void
    {
        User::factory()->superAdmin()->create(['email' => 'admin@example.com']);

        $this->artisan('astrea:create-super-admin', ['--email' => 'admin@example.com', '--name' => 'X'])->assertFailed();
        $this->artisan('astrea:create-super-admin', ['--email' => 'not-an-email', '--name' => 'X'])->assertFailed();
        $this->assertSame(1, User::count());
    }

    public function test_valid_link_sets_password_once(): void
    {
        $user = User::factory()->superAdmin()->create(['must_set_password' => true]);
        $token = $this->tokenFrom(app(InitialPasswordService::class)->issue($user));

        $this->get('/setup-password/'.$token)->assertOk()->assertSee($user->email);

        $this->post('/setup-password/'.$token, ['password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123'])
            ->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('StrongPass123', $user->password));
        $this->assertFalse($user->must_set_password);

        // Second use fails.
        $this->post('/setup-password/'.$token, ['password' => 'OtherPass123', 'password_confirmation' => 'OtherPass123'])
            ->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('StrongPass123', $user->fresh()->password));
    }

    public function test_expired_link_is_rejected(): void
    {
        $user = User::factory()->superAdmin()->create();
        $token = $this->tokenFrom(app(InitialPasswordService::class)->issue($user, 60));

        $this->travel(61)->minutes();

        $this->get('/setup-password/'.$token)->assertOk()->assertSee(__('astrea.setup_link_invalid'));
        $this->post('/setup-password/'.$token, ['password' => 'StrongPass123', 'password_confirmation' => 'StrongPass123'])
            ->assertSessionHasErrors('password');
    }

    public function test_unknown_token_is_rejected(): void
    {
        $this->get('/setup-password/'.str_repeat('a', 64))->assertOk()->assertSee(__('astrea.setup_link_invalid'));
    }

    public function test_tokens_are_stored_hashed(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFrom(app(InitialPasswordService::class)->issue($user));

        $this->assertDatabaseMissing('initial_password_tokens', ['token_hash' => $token]);
        $this->assertDatabaseHas('initial_password_tokens', ['token_hash' => hash('sha256', $token)]);
    }
}
