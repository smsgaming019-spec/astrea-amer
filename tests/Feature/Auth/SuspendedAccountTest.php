<?php

namespace Tests\Feature\Auth;

use App\Enums\AccountStatus;
use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuspendedAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_user_cannot_log_in(): void
    {
        $user = User::factory()->suspended()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123'])
            ->assertSessionHasErrors(['email' => __('auth.suspended')]);
        $this->assertGuest();
    }

    public function test_suspended_status_is_not_revealed_with_wrong_password(): void
    {
        $user = User::factory()->suspended()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_user_suspended_during_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->forceFill(['status' => AccountStatus::Suspended])->save();

        $this->get('/dashboard')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_users_of_a_suspended_business_cannot_log_in(): void
    {
        $business = Business::factory()->suspended()->create();
        $owner = User::factory()->owner($business)->create();

        $this->post('/login', ['email' => $owner->email, 'password' => 'Password123'])
            ->assertSessionHasErrors(['email' => __('auth.suspended')]);
        $this->assertGuest();
    }

    public function test_business_suspended_during_session_logs_staff_out(): void
    {
        $business = Business::factory()->create();
        $staff = User::factory()->staff($business)->create();

        $this->actingAs($staff)->get('/dashboard')->assertOk();
        $business->forceFill(['status' => BusinessStatus::Suspended])->save();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
