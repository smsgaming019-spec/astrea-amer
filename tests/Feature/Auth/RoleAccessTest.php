<?php

namespace Tests\Feature\Auth;

use App\Models\Business;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_staff_cannot_open_super_admin_area(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->staff()->create())->get('/admin')->assertForbidden();
    }

    public function test_super_admin_cannot_open_business_dashboard_directly(): void
    {
        $this->actingAs(User::factory()->superAdmin()->withTwoFactor()->create())->get('/dashboard')->assertForbidden();
    }

    public function test_super_admin_without_two_factor_is_sent_to_security_setup(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get('/admin')->assertRedirect(route('account.security'));
    }

    public function test_super_admin_with_two_factor_opens_admin_area(): void
    {
        $this->actingAs(User::factory()->superAdmin()->withTwoFactor()->create())->get('/admin')->assertOk();
    }

    public function test_super_admin_cannot_disable_two_factor(): void
    {
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();

        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
            ->delete('/user/two-factor-authentication')->assertForbidden();

        $this->assertNotNull($admin->fresh()->two_factor_secret);
    }

    public function test_owner_can_enable_two_factor_optionally(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
            ->post('/user/two-factor-authentication')->assertRedirect();

        $this->assertNotNull($owner->fresh()->two_factor_secret);
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);
    }

    public function test_security_page_requires_password_confirmation(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get('/account/security')->assertRedirect(route('password.confirm'));
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])->get('/account/security')->assertOk();
    }

    public function test_staff_permissions_are_limited_and_owner_has_all(): void
    {
        $this->seed(PermissionSeeder::class);
        $business = Business::factory()->create();
        $owner = User::factory()->owner($business)->create();
        $staff = User::factory()->staff($business)->create();

        $this->assertTrue(Gate::forUser($owner)->allows('business-permission', 'customers.view'));
        $this->assertFalse(Gate::forUser($staff)->allows('business-permission', 'customers.view'));

        $staff->permissions()->attach(Permission::where('key', 'customers.view')->value('id'));
        $staff->refresh();

        $this->assertTrue(Gate::forUser($staff)->allows('business-permission', 'customers.view'));
        $this->assertFalse(Gate::forUser($staff)->allows('business-permission', 'prizes.manage'));
    }

    public function test_owner_manages_only_own_staff(): void
    {
        $a = Business::factory()->create();
        $b = Business::factory()->create();
        $ownerA = User::factory()->owner($a)->create();
        $staffA = User::factory()->staff($a)->create();
        $staffB = User::factory()->staff($b)->create();
        $otherOwnerA = User::factory()->owner($a)->create();
        $admin = User::factory()->superAdmin()->create();

        $this->assertTrue($ownerA->can('update', $staffA));
        $this->assertFalse($ownerA->can('update', $staffB));
        $this->assertFalse($ownerA->can('view', $staffB));
        $this->assertFalse($ownerA->can('update', $otherOwnerA));
        $this->assertFalse($ownerA->can('view', $admin));
        $this->assertFalse($staffA->can('update', $staffA));
    }

    public function test_only_super_admin_can_create_or_suspend_businesses(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->owner($business)->create();
        $admin = User::factory()->superAdmin()->create();

        $this->assertFalse($owner->can('create', Business::class));
        $this->assertFalse($owner->can('suspend', $business));
        $this->assertTrue($admin->can('create', Business::class));
        $this->assertTrue($admin->can('suspend', $business));
    }
}
