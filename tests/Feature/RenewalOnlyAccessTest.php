<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Models\ActivationRequest;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ActivationRequested;
use App\Services\BusinessService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Owner decision 2026-12-17: after a base-plan suspension the owner may sign in to a renewal-only page.
 */
class RenewalOnlyAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    private User $owner;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create();
        $this->owner = User::factory()->owner($this->business)->create();
        $this->staff = User::factory()->staff($this->business)->create();

        app(SubscriptionService::class)->create($this->business, null, [
            'amount' => 30, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addHour(), 'grace_days' => 0,
        ], $this->admin);
        $this->travel(2)->hours();
        app(SubscriptionService::class)->sweep();
        $this->assertSame('base_plan_expired', $this->business->fresh()->suspension_cause);
    }

    private function login(User $user)
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'Password123']);
    }

    public function test_owner_signs_in_and_lands_on_renewal_page(): void
    {
        $this->login($this->owner)->assertRedirect(route('renewal.show'));

        $this->get('/renewal')->assertOk()
            ->assertSee(__('renewal.title'))
            ->assertSee(__('renewal.data_safe'))
            ->assertSee(__('renewal.request'));
    }

    public function test_owner_can_reach_nothing_else(): void
    {
        $this->actingAs($this->owner);

        $this->get('/dashboard')->assertRedirect(route('renewal.show'));
        $this->get('/home')->assertRedirect(route('renewal.show'));
        $this->get('/account/security')->assertRedirect(route('renewal.show'));
        $this->getJson('/dashboard')->assertForbidden();
        $this->post('/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_renewal_request_reaches_super_admin_once(): void
    {
        $this->actingAs($this->owner);

        $this->post('/renewal', ['message' => 'Call me after 5pm'])->assertRedirect(route('renewal.show'))->assertSessionHas('status');
        $req = $this->platform(fn () => ActivationRequest::firstOrFail());
        $this->assertNull($req->bundle_id);
        $this->assertSame('Call me after 5pm', $req->message);
        Notification::assertSentTo($this->admin, ActivationRequested::class);

        $this->get('/renewal')->assertSee(__('renewal.pending', ['date' => fmt_date($req->created_at, tz: $this->business->timezone)]))->assertDontSee(__('renewal.request').'</button>', false);
        $this->post('/renewal', [])->assertSessionHasErrors('bundle_id');
        $this->assertSame(1, $this->platform(fn () => ActivationRequest::count()));
    }

    public function test_approving_renewal_reactivates_business_and_dashboard(): void
    {
        $this->actingAs($this->owner)->post('/renewal');
        $req = $this->platform(fn () => ActivationRequest::firstOrFail());

        $this->actingAs($this->admin);
        $this->get("/admin/requests/{$req->id}")->assertOk()->assertSee(__('admin.base_plan'));
        $this->admin->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'type' => ActivationRequested::class,
            'data' => (new ActivationRequested($req))->toArray($this->admin),
        ]);
        $this->get('/admin/notifications')->assertSee(__('admin.n_renewal', ['business' => $this->business->label]));
        $this->post("/admin/requests/{$req->id}/approve", [
            'period' => 'monthly', 'amount' => '30', 'currency' => 'USD', 'starts_at' => now($this->business->timezone)->toDateString(),
            'expires_at' => now($this->business->timezone)->addMonth()->toDateString(), 'grace_days' => '3',
        ])->assertSessionHasNoErrors();

        $this->assertSame(BusinessStatus::Active, $this->business->fresh()->status);
        $this->assertNull($this->platform(fn () => Subscription::latest('id')->first())->bundle_id);

        $this->actingAs($this->owner);
        $this->get('/renewal')->assertRedirect(route('dashboard.home'));
        $this->get('/dashboard')->assertOk();
    }

    public function test_staff_stay_fully_blocked(): void
    {
        $this->login($this->staff)->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->staff)->get('/renewal')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_manual_suspension_keeps_owner_fully_blocked(): void
    {
        app(BusinessService::class)->changeStatus($this->business->fresh(), BusinessStatus::Suspended, $this->admin, 'Fraud check');
        $this->assertSame('manual', $this->business->fresh()->suspension_cause);

        $this->login($this->owner)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_suspended_owner_account_stays_blocked(): void
    {
        $this->owner->forceFill(['status' => 'suspended'])->save();

        $this->login($this->owner)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_active_owner_is_sent_away_from_renewal_page(): void
    {
        $other = Business::factory()->create();
        $owner = User::factory()->owner($other)->create();

        $this->actingAs($owner)->get('/renewal')->assertRedirect(route('dashboard.home'));
        $this->post('/renewal')->assertForbidden();
    }

    public function test_renewal_page_in_arabic(): void
    {
        $this->owner->forceFill(['locale' => 'ar'])->save();
        $this->actingAs($this->owner)->get('/renewal')->assertOk()->assertSee('dir="rtl"', false)->assertSee(__('renewal.title', [], 'ar'));
    }
}
