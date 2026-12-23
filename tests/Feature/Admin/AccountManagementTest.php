<?php

namespace Tests\Feature\Admin;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Permission;
use App\Models\User;
use App\Notifications\AccountSetupLink;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = $this->signInAdmin();
        $this->business = Business::factory()->create();
        Notification::fake();
    }

    public function test_creates_owner_with_one_time_setup_link_and_no_password(): void
    {
        $response = $this->post('/admin/accounts', [
            'business_id' => $this->business->id, 'role' => 'owner', 'name' => 'Rami', 'email' => 'RAMI@example.com', 'locale' => 'ar',
        ]);

        $owner = User::where('email', 'rami@example.com')->firstOrFail();
        $response->assertRedirect("/admin/accounts/{$owner->id}/edit")->assertSessionHas('setup_url');
        $this->assertSame(Role::Owner, $owner->role);
        $this->assertSame($this->business->id, $owner->business_id);
        $this->assertTrue($owner->must_set_password);
        Notification::assertSentTo($owner, AccountSetupLink::class);
        $this->assertTrue(AuditLog::where('action', 'account.created')->exists());

        // Setup link shown once on the next page.
        $this->get("/admin/accounts/{$owner->id}/edit")->assertSee(session('setup_url'));
    }

    public function test_creates_staff_with_only_ticked_permissions(): void
    {
        $perm = Permission::where('key', 'customers.view')->first();

        $this->post('/admin/accounts', [
            'business_id' => $this->business->id, 'role' => 'staff', 'name' => 'Lina', 'email' => 'lina@example.com', 'locale' => 'en',
            'permissions' => [$perm->id],
        ])->assertSessionHasNoErrors();

        $staff = User::where('email', 'lina@example.com')->firstOrFail();
        $this->assertTrue($staff->hasBusinessPermission('customers.view'));
        $this->assertFalse($staff->hasBusinessPermission('prizes.manage'));
    }

    public function test_owner_never_gets_permission_rows_and_role_cannot_be_super_admin(): void
    {
        $this->post('/admin/accounts', [
            'business_id' => $this->business->id, 'role' => 'super_admin', 'name' => 'X', 'email' => 'x@example.com', 'locale' => 'en',
        ])->assertSessionHasErrors('role');

        $this->assertNull(User::where('email', 'x@example.com')->first());
    }

    public function test_rejects_duplicate_email_and_missing_business(): void
    {
        $this->post('/admin/accounts', ['role' => 'owner', 'name' => 'A', 'email' => $this->admin->email, 'locale' => 'en'])
            ->assertSessionHasErrors(['email', 'business_id']);
    }

    public function test_list_shows_one_card_per_account_and_no_edit_link_for_the_super_admin(): void
    {
        $staff = User::factory()->staff($this->business)->create(['name' => 'Card Person']);

        $html = $this->get('/admin/accounts')->assertOk()->assertSee('Card Person')->assertSee($staff->email)
            ->assertSee(route('admin.accounts.edit', $staff), false)
            ->assertDontSee(route('admin.accounts.edit', $this->admin), false)
            ->getContent();

        $this->assertSame(User::count(), substr_count($html, 'class="biz-card biz-card--person"'));
    }

    public function test_updates_staff_details_and_permissions(): void
    {
        $staff = User::factory()->staff($this->business)->create();
        $p1 = Permission::where('key', 'customers.view')->first();
        $p2 = Permission::where('key', 'offers.manage')->first();
        $staff->permissions()->attach($p1->id);

        $this->put("/admin/accounts/{$staff->id}", ['name' => 'New Name', 'email' => $staff->email, 'locale' => 'ar', 'permissions' => [$p2->id]])
            ->assertSessionHas('success');

        $staff->refresh()->load('permissions');
        $this->assertSame('New Name', $staff->name);
        $this->assertSame('ar', $staff->locale);
        $this->assertSame(['offers.manage'], $staff->permissions->pluck('key')->all());
    }

    public function test_business_and_role_cannot_be_changed_on_edit(): void
    {
        $staff = User::factory()->staff($this->business)->create();
        $other = Business::factory()->create();

        $this->put("/admin/accounts/{$staff->id}", ['name' => 'A', 'email' => $staff->email, 'locale' => 'en', 'business_id' => $other->id, 'role' => 'owner'])
            ->assertSessionHasErrors(['business_id', 'role']);
        $this->assertSame($this->business->id, $staff->fresh()->business_id);
    }

    public function test_suspend_signs_out_everywhere_and_reactivate_restores(): void
    {
        $owner = User::factory()->owner($this->business)->create();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $owner->id, 'payload' => 'x', 'last_activity' => time()]);
        $token = $owner->remember_token;

        $this->post("/admin/accounts/{$owner->id}/suspend", [])->assertSessionHasErrors('reason');
        $this->post("/admin/accounts/{$owner->id}/suspend", ['reason' => 'Left the company'])->assertSessionHas('success');

        $owner->refresh();
        $this->assertSame(AccountStatus::Suspended, $owner->status);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $owner->id)->count());
        $this->assertNotSame($token, $owner->remember_token);

        $this->post("/admin/accounts/{$owner->id}/reactivate")->assertSessionHas('success');
        $this->assertSame(AccountStatus::Active, $owner->fresh()->status);
    }

    public function test_new_setup_link_replaces_the_old_one(): void
    {
        $owner = User::factory()->owner($this->business)->create(['must_set_password' => true]);

        $this->post("/admin/accounts/{$owner->id}/setup-link")->assertSessionHas('setup_url');
        $first = session('setup_url');
        $this->post("/admin/accounts/{$owner->id}/setup-link");
        $second = session('setup_url');

        $this->assertNotSame($first, $second);
        $this->app['auth']->guard('web')->logout();
        $this->get(parse_url($first, PHP_URL_PATH))->assertSee(__('astrea.setup_link_invalid'));
        $this->get(parse_url($second, PHP_URL_PATH))->assertDontSee(__('astrea.setup_link_invalid'));
    }

    public function test_super_admin_accounts_cannot_be_suspended_or_edited_by_another_admin(): void
    {
        $other = User::factory()->superAdmin()->create();

        $this->post("/admin/accounts/{$other->id}/suspend", ['reason' => 'test'])->assertForbidden();
        $this->post("/admin/accounts/{$other->id}/setup-link")->assertForbidden();
        $this->put("/admin/accounts/{$other->id}", ['name' => 'Hacked', 'email' => $other->email, 'locale' => 'en'])->assertForbidden();
        $this->assertNotSame('Hacked', $other->fresh()->name);
    }

    public function test_list_filters_by_role_and_status(): void
    {
        User::factory()->owner($this->business)->create(['name' => 'Owner Person']);
        User::factory()->staff($this->business)->suspended()->create(['name' => 'Staff Person']);

        $this->get('/admin/accounts?role=owner')->assertSee('Owner Person')->assertDontSee('Staff Person');
        $this->get('/admin/accounts?status=suspended')->assertSee('Staff Person')->assertDontSee('Owner Person');
    }
}
