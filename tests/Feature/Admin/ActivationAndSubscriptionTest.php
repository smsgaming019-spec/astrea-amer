<?php

namespace Tests\Feature\Admin;

use App\Models\ActivationRequest;
use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\BusinessFeature;
use App\Models\Price;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ActivationRequested;
use App\Notifications\SubscriptionStage;
use App\Services\ActivationService;
use App\Services\EntitlementService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ActivationAndSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    private User $owner;

    private Bundle $loyalty;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = $this->signInAdmin();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut']);
        app(EntitlementService::class)->syncLockedFeatures($this->business);
        $this->owner = User::factory()->owner($this->business)->create();
        $this->loyalty = Bundle::where('key', 'premium')->first();
    }

    private function enabled(string $feature = 'loyalty_card'): bool
    {
        return app(EntitlementService::class)->isEnabled($this->business, $feature);
    }

    private function subData(array $over = []): array
    {
        return array_merge(['period' => 'monthly', 'amount' => '25', 'currency' => 'USD', 'starts_at' => now('Asia/Beirut')->toDateString(), 'expires_at' => now('Asia/Beirut')->addMonth()->toDateString(), 'grace_days' => '3'], $over);
    }

    public function test_every_optional_feature_starts_locked_and_core_is_on(): void
    {
        foreach (['loyalty_card', 'spin_wheel', 'scratch_win', 'offers', 'events', 'themes', 'campaigns', 'google_review', 'survey', 'monthly_draw'] as $f) {
            $this->assertFalse($this->enabled($f), $f);
        }
        $this->assertTrue($this->enabled('public_page'));
        $this->assertFalse($this->enabled('does_not_exist'));
    }

    public function test_owner_request_notifies_admin_and_duplicate_is_refused(): void
    {
        Notification::fake();
        app(ActivationService::class)->request($this->business, $this->loyalty, $this->owner, 'Please');

        Notification::assertSentTo($this->admin, ActivationRequested::class);
        $this->expectException(ValidationException::class);
        app(ActivationService::class)->request($this->business, $this->loyalty, $this->owner, 'Again');
    }

    public function test_approving_a_request_records_subscription_and_unlocks_bundle(): void
    {
        $req = app(ActivationService::class)->request($this->business, $this->loyalty, $this->owner, null);

        $response = $this->post("/admin/requests/{$req->id}/approve", $this->subData(['decision_note' => 'Paid cash']));

        $sub = $this->platform(fn () => Subscription::firstOrFail());
        $response->assertRedirect("/admin/subscriptions/{$sub->id}");
        $this->assertSame('active', $sub->status);
        $this->assertSame($req->id, $sub->activation_request_id);
        $this->assertSame('approved', $this->platform(fn () => $req->fresh()->status));
        $this->assertTrue($this->enabled('loyalty_card'));
        $this->assertTrue($this->enabled('spin_wheel'));
        $this->assertTrue($this->enabled('offers')); // Premium includes Growth
        $this->assertTrue(AuditLog::where('action', 'bundle.unlocked')->exists());

        // The end date is the end of that day in the business's timezone.
        $this->assertSame('23:59', $sub->expires_at->copy()->setTimezone('Asia/Beirut')->format('H:i'));

        // A decided request cannot be decided again.
        $this->post("/admin/requests/{$req->id}/approve", $this->subData())->assertSessionHasErrors('status');
        $this->post("/admin/requests/{$req->id}/reject", ['reason' => 'x x x'])->assertSessionHasErrors('status');
        $this->assertSame(1, $this->platform(fn () => Subscription::count()));
    }

    public function test_rejecting_requires_a_reason_and_unlocks_nothing(): void
    {
        $req = app(ActivationService::class)->request($this->business, $this->loyalty, $this->owner, null);

        $this->post("/admin/requests/{$req->id}/reject", [])->assertSessionHasErrors('reason');
        $this->post("/admin/requests/{$req->id}/reject", ['reason' => 'Payment not received'])->assertRedirect('/admin/requests');

        $this->assertSame('rejected', $this->platform(fn () => $req->fresh()->status));
        $this->assertFalse($this->enabled());
    }

    public function test_price_of_another_bundle_is_refused(): void
    {
        $req = app(ActivationService::class)->request($this->business, $this->loyalty, $this->owner, null);
        $other = Price::create(['bundle_id' => Bundle::where('key', 'growth')->first()->id, 'period' => 'monthly', 'amount' => 9, 'currency' => 'USD']);

        $this->post("/admin/requests/{$req->id}/approve", $this->subData(['price_id' => $other->id]))->assertSessionHasErrors('price_id');
        $this->assertFalse($this->enabled());
    }

    public function test_price_fills_amount_when_amount_left_empty(): void
    {
        $price = Price::create(['bundle_id' => $this->loyalty->id, 'period' => 'monthly', 'amount' => 19.99, 'currency' => 'EUR']);

        $this->post('/admin/subscriptions', $this->subData(['business_id' => $this->business->id, 'bundle_id' => $this->loyalty->id, 'price_id' => $price->id, 'amount' => '', 'currency' => '']))
            ->assertSessionHasNoErrors();

        $sub = $this->platform(fn () => Subscription::firstOrFail());
        $this->assertSame('19.99', $sub->amount);
        $this->assertSame('EUR', $sub->currency);
    }

    public function test_direct_subscription_validation(): void
    {
        $this->post('/admin/subscriptions', ['business_id' => $this->business->id, 'period' => 'weekly', 'starts_at' => 'x', 'grace_days' => 99])
            ->assertSessionHasErrors(['period', 'starts_at', 'grace_days', 'amount']);
        $this->post('/admin/subscriptions', $this->subData(['business_id' => $this->business->id, 'bundle_id' => $this->loyalty->id, 'expires_at' => now()->subYear()->toDateString()]))
            ->assertSessionHasErrors('expires_at');
    }

    public function test_second_open_subscription_for_same_bundle_is_refused(): void
    {
        $payload = $this->subData(['business_id' => $this->business->id, 'bundle_id' => $this->loyalty->id]);

        $this->post('/admin/subscriptions', $payload)->assertSessionHasNoErrors();
        $this->post('/admin/subscriptions', $payload)->assertSessionHasErrors('bundle_id');
        $this->assertSame(1, $this->platform(fn () => Subscription::count()));
    }

    public function test_future_start_unlocks_only_when_the_day_arrives(): void
    {
        $this->post('/admin/subscriptions', $this->subData([
            'business_id' => $this->business->id, 'bundle_id' => $this->loyalty->id,
            'starts_at' => now('Asia/Beirut')->addDays(2)->toDateString(), 'expires_at' => now('Asia/Beirut')->addMonth()->toDateString(),
        ]));

        $this->assertSame('scheduled', $this->platform(fn () => Subscription::first())->status);
        $this->assertFalse($this->enabled());

        $this->travel(3)->days();
        app(SubscriptionService::class)->sweep();

        $this->assertSame('active', $this->platform(fn () => Subscription::first())->status);
        $this->assertTrue($this->enabled());
    }

    public function test_three_stage_warnings_then_grace_then_lock(): void
    {
        Notification::fake();
        $service = app(SubscriptionService::class);
        $sub = $service->create($this->business, $this->loyalty, [
            'amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDays(20), 'expires_at' => now()->addDays(10), 'grace_days' => 2,
        ], $this->admin);

        $this->assertSame(0, array_sum($service->sweep()));

        $this->travel(4)->days();          // 6 days left → gentle warning
        $this->assertSame(1, $service->sweep()['warned_7d']);
        $this->assertSame(0, $service->sweep()['warned_7d']); // only once
        Notification::assertSentTo($this->owner, SubscriptionStage::class, fn ($n) => $n->toArray($this->owner)['stage'] === 'warn_7d');
        Notification::assertSentTo($this->admin, SubscriptionStage::class);

        $this->travel(4)->days();          // 2 days left → clear warning
        $this->assertSame(1, $service->sweep()['warned_3d']);
        $this->assertSame(0, $service->sweep()['warned_3d']);

        $this->travel(3)->days();          // ended → grace, still usable
        $this->assertSame(1, $service->sweep()['grace']);
        $this->assertSame('grace', $this->platform(fn () => $sub->fresh())->status);
        $this->assertTrue($this->enabled());

        $this->travel(3)->days();          // grace over → locked, data kept
        $this->assertSame(1, $service->sweep()['expired']);
        $this->assertSame('expired', $this->platform(fn () => $sub->fresh())->status);
        $this->assertFalse($this->enabled());
        $this->assertSame(1, $this->platform(fn () => Subscription::count()));
        $this->assertSame(13, $this->platform(fn () => BusinessFeature::where('business_id', $this->business->id)->count()));
        // The plan is the base plan now: when it ends and no other plan is open, the business is suspended (data kept).
        Notification::assertSentTo($this->owner, SubscriptionStage::class, fn ($n) => $n->toArray($this->owner)['stage'] === 'suspended');
        $this->assertSame('base_plan_expired', $this->business->fresh()->suspension_cause);
    }

    public function test_zero_grace_locks_at_once(): void
    {
        $sub = app(SubscriptionService::class)->create($this->business, $this->loyalty, [
            'amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDays(5), 'expires_at' => now()->addHour(), 'grace_days' => 0,
        ], $this->admin);

        $this->travel(2)->hours();
        app(SubscriptionService::class)->sweep();

        $this->assertSame('expired', $this->platform(fn () => $sub->fresh())->status);
        $this->assertFalse($this->enabled());
    }

    public function test_sweep_command_runs(): void
    {
        $this->artisan('astrea:subscriptions:sweep')->assertSuccessful();
    }

    public function test_renew_unlocks_again_and_resets_warnings(): void
    {
        $sub = app(SubscriptionService::class)->create($this->business, $this->loyalty, [
            'amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addHour(), 'grace_days' => 0,
        ], $this->admin);
        $this->travel(2)->hours();
        app(SubscriptionService::class)->sweep();
        $this->assertFalse($this->enabled());

        $this->post("/admin/subscriptions/{$sub->id}/renew", ['expires_at' => now()->subDay()->toDateString()])->assertSessionHasErrors('expires_at');
        $this->post("/admin/subscriptions/{$sub->id}/renew", ['expires_at' => now()->addMonth()->toDateString()])->assertSessionHas('success');

        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertNull($sub->warned_7d_at);
        $this->assertTrue($this->enabled());
    }

    public function test_cancel_requires_reason_locks_bundle_and_cannot_be_renewed(): void
    {
        $sub = app(SubscriptionService::class)->create($this->business, $this->loyalty, [
            'amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDay(), 'expires_at' => null, 'grace_days' => 0,
        ], $this->admin);
        $this->assertTrue($this->enabled());

        $this->post("/admin/subscriptions/{$sub->id}/cancel", [])->assertSessionHasErrors('reason');
        $this->post("/admin/subscriptions/{$sub->id}/cancel", ['reason' => 'Customer asked'])->assertSessionHas('success');

        $this->assertSame('cancelled', $this->platform(fn () => $sub->fresh())->status);
        $this->assertFalse($this->enabled());
        $this->post("/admin/subscriptions/{$sub->id}/cancel", ['reason' => 'again'])->assertSessionHasErrors('reason');
        $this->post("/admin/subscriptions/{$sub->id}/renew", ['expires_at' => now()->addMonth()->toDateString()])->assertSessionHasErrors('expires_at');
    }

    public function test_feature_middleware_blocks_locked_features_on_the_server(): void
    {
        Route::middleware(['web', 'auth', 'role:owner,staff', 'feature:loyalty_card'])->get('/_test/loyalty', fn () => 'ok');
        $this->app['router']->aliasMiddleware('feature', \App\Http\Middleware\EnsureFeatureEnabled::class);

        $this->actingAs($this->owner)->get('/_test/loyalty')->assertForbidden();

        app(SubscriptionService::class)->create($this->business, $this->loyalty, [
            'amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDay(), 'expires_at' => null, 'grace_days' => 0,
        ], $this->admin);

        $this->actingAs($this->owner)->get('/_test/loyalty')->assertOk();
    }

    public function test_grace_days_default_to_three_and_can_be_changed(): void
    {
        $this->get('/admin/subscriptions/create?business='.$this->business->id)->assertOk()->assertSee('name="grace_days" value="3"', false);

        $this->post('/admin/subscriptions', $this->subData(['business_id' => $this->business->id, 'bundle_id' => $this->loyalty->id, 'grace_days' => '']))
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $this->platform(fn () => Subscription::first())->grace_days);

        $this->post('/admin/subscriptions', $this->subData(['business_id' => $this->business->id, 'bundle_id' => Bundle::where('key', 'growth')->first()->id, 'grace_days' => '0']))
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $this->platform(fn () => Subscription::latest('id')->first())->grace_days);
    }

    public function test_only_plans_can_be_recorded_now(): void
    {
        // The old "base plan only" and retired bundles are no longer sold (owner decision 2026-12-20).
        $this->post('/admin/subscriptions', $this->subData(['business_id' => $this->business->id, 'bundle_id' => '']))->assertSessionHasErrors('bundle_id');
        $this->assertSame(0, $this->platform(fn () => Subscription::count()));

        $essential = Bundle::where('key', 'essential')->first();
        $this->post('/admin/subscriptions', $this->subData(['business_id' => $this->business->id, 'bundle_id' => $essential->id]))->assertSessionHasNoErrors();
        $this->assertTrue($this->enabled('google_review'));
        $this->assertFalse($this->enabled());
    }

    private function basePlan(array $over = []): Subscription
    {
        return app(SubscriptionService::class)->create($this->business, null, array_merge([
            'amount' => 30, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addHour(), 'grace_days' => 3,
        ], $over), $this->admin);
    }

    public function test_ended_base_plan_suspends_business_after_grace_and_renewal_reactivates(): void
    {
        Notification::fake();
        $sub = $this->basePlan();
        $service = app(SubscriptionService::class);

        $this->travel(2)->hours();
        $service->sweep();
        $this->assertSame('grace', $this->platform(fn () => $sub->fresh())->status);
        $this->assertTrue($this->owner->fresh()->canAccess()); // still running during grace

        $this->travel(3)->days();
        $service->sweep();
        $business = $this->business->fresh();
        $this->assertSame(\App\Enums\BusinessStatus::Suspended, $business->status);
        $this->assertSame('base_plan_expired', $business->suspension_cause);
        $this->assertFalse($this->owner->fresh()->canAccess());
        $this->assertSame(1, User::whereKey($this->owner->id)->count()); // data kept
        Notification::assertSentTo($this->admin, SubscriptionStage::class, fn ($n) => $n->toArray($this->admin)['stage'] === 'suspended');
        $this->get("/admin/businesses/{$this->business->id}")->assertSee(__('admin.suspended_base_plan'));

        $this->post("/admin/subscriptions/{$sub->id}/renew", ['expires_at' => now()->addMonth()->toDateString()])->assertSessionHas('success');
        $business = $this->business->fresh();
        $this->assertSame(\App\Enums\BusinessStatus::Active, $business->status);
        $this->assertNull($business->suspension_cause);
        $this->assertTrue($this->owner->fresh()->canAccess());
    }

    public function test_base_plan_never_lifts_a_manual_suspension(): void
    {
        Notification::fake();
        $sub = $this->basePlan(['grace_days' => 0]);
        $this->post("/admin/businesses/{$this->business->id}/suspend", ['reason' => 'Fraud check']);
        $this->assertSame('manual', $this->business->fresh()->suspension_cause);

        $this->travel(2)->hours();
        app(SubscriptionService::class)->sweep();
        $this->assertSame('manual', $this->business->fresh()->suspension_cause);

        $this->post("/admin/subscriptions/{$sub->id}/renew", ['expires_at' => now()->addMonth()->toDateString()]);
        $this->assertSame(\App\Enums\BusinessStatus::Suspended, $this->business->fresh()->status);
    }

    public function test_new_plan_reactivates_auto_suspended_business(): void
    {
        Notification::fake();
        app(SubscriptionService::class)->create($this->business, $this->loyalty, [
            'amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subMonth(), 'expires_at' => now()->addHour(), 'grace_days' => 0,
        ], $this->admin);
        $this->basePlan(['grace_days' => 0]);

        $this->travel(2)->hours();
        app(SubscriptionService::class)->sweep();
        $this->assertSame('base_plan_expired', $this->business->fresh()->suspension_cause);

        // Recording a plan (Essential) reactivates; what Essential does not include stays locked.
        $this->post('/admin/subscriptions', $this->subData(['business_id' => $this->business->id, 'bundle_id' => Bundle::where('key', 'essential')->first()->id]))->assertSessionHasNoErrors();
        $this->assertSame(\App\Enums\BusinessStatus::Active, $this->business->fresh()->status);
        $this->assertFalse($this->enabled());
    }

    public function test_subscription_list_filters(): void
    {
        app(SubscriptionService::class)->create($this->business, $this->loyalty, [
            'amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(3), 'grace_days' => 0,
        ], $this->admin);

        $this->get('/admin/subscriptions?filter=expiring')->assertSee($this->business->name_en);
        $this->get('/admin/subscriptions?status=expired')->assertSee(__('admin.no_subscriptions'));
    }

    public function test_tenant_scope_is_not_bypassed_for_activation_requests_outside_admin(): void
    {
        app(ActivationService::class)->request($this->business, $this->loyalty, $this->owner, null);
        app(\App\Support\Tenancy\TenantContext::class)->clear();

        $this->assertSame(0, ActivationRequest::count());
    }
}
