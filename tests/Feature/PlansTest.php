<?php

namespace Tests\Feature;

use App\Models\ActivationRequest;
use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ActivationDecided;
use App\Services\ActivationService;
use App\Services\EntitlementService;
use App\Services\SubscriptionService;
use App\Support\PaymentSettings;
use App\Support\PlanCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Essential / Growth / Premium: one catalog, cumulative tiers, request → approval, access refresh. */
class PlansTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut', 'currency' => 'USD']);
        app(EntitlementService::class)->syncLockedFeatures($this->business);
        $this->owner = User::factory()->owner($this->business)->create();
    }

    private function plan(string $key): Bundle
    {
        return $this->platform(fn () => Bundle::where('key', $key)->firstOrFail());
    }

    private function record(string $key, array $over = []): Subscription
    {
        return app(SubscriptionService::class)->create($this->business, $this->plan($key), array_merge([
            'period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3,
        ], $over), $this->admin);
    }

    private function enabled(string $feature): bool
    {
        return app(EntitlementService::class)->isEnabled($this->business->fresh(), $feature);
    }

    public function test_benefit_counts_are_cumulative_5_12_19(): void
    {
        $this->assertSame(5, PlanCatalog::benefitCount('essential'));
        $this->assertSame(12, PlanCatalog::benefitCount('growth'));
        $this->assertSame(19, PlanCatalog::benefitCount('premium'));
        foreach (['en', 'ar'] as $locale) {
            app()->setLocale($locale);
            foreach (PlanCatalog::benefits() as $b) {
                $this->assertNotSame('plans.b.'.$b['n'], $b['text'], "$locale benefit {$b['n']} is translated");
            }
        }
        $this->assertSame('premium', PlanCatalog::minimumPlanFor('monthly_draw'));
        $this->assertSame('growth', PlanCatalog::minimumPlanFor('analytics'));
    }

    public function test_each_plan_opens_only_its_own_tools_on_the_server(): void
    {
        $this->actingAs($this->owner);
        $this->get(route('dashboard.marketing.offers'))->assertForbidden();
        $this->get(route('dashboard.loyalty.index'))->assertForbidden();

        $this->record('essential');
        $this->assertTrue($this->enabled('google_review'));
        $this->get(route('dashboard.marketing.offers'))->assertForbidden();
        $this->get(route('dashboard.analytics'))->assertForbidden();

        $this->record('growth', ['amount' => 15]);
        $this->get(route('dashboard.marketing.offers'))->assertOk();
        $this->get(route('dashboard.analytics'))->assertOk();
        $this->get(route('dashboard.loyalty.index'))->assertForbidden();
        $this->get(route('dashboard.engagement.draw'))->assertForbidden();
        $this->assertTrue($this->enabled('google_review')); // Growth includes Essential

        $this->record('premium', ['amount' => 25]);
        $this->get(route('dashboard.loyalty.index'))->assertOk();
        $this->get(route('dashboard.engagement.draw'))->assertOk();
        $this->get(route('dashboard.marketing.offers'))->assertOk();
        // Only one plan is open at a time: each new plan replaced the one before.
        $this->assertSame(1, $this->platform(fn () => Subscription::where('business_id', $this->business->id)->whereIn('status', ['active', 'grace'])->count()));
        $this->assertTrue(AuditLog::where('action', 'subscription.replaced')->exists());
    }

    public function test_owner_requests_a_higher_plan_with_the_quoted_price_and_a_receipt(): void
    {
        $this->record('essential');
        $this->actingAs($this->owner);
        $this->get(route('dashboard.plans.index'))->assertOk()
            ->assertSee(__('owner.plan_state.current'))->assertSee('180')->assertSee('300')
            ->assertSee(__('owner.compare_all'));

        $this->post(route('dashboard.plans.request', $this->plan('growth')), [
            'period' => 'yearly', 'payment_amount' => '180', 'payment_reference' => 'TR-1',
            'receipt' => UploadedFile::fake()->image('receipt.jpg'),
        ])->assertRedirect(route('dashboard.plans.index'));

        $req = $this->platform(fn () => ActivationRequest::firstOrFail());
        $this->assertSame('pending', $req->status);
        $this->assertSame('yearly', $req->period);
        $this->assertSame('180.00', $req->quoted_amount);
        $this->assertSame('USD', $req->quoted_currency);
        $this->assertSame($this->plan('essential')->id, $req->current_bundle_id);
        Storage::disk('local')->assertExists($req->receipt_path);
        $this->assertTrue($this->admin->notifications()->exists());

        // Pending: no second request, and the page says so.
        $this->post(route('dashboard.plans.request', $this->plan('premium')), ['period' => 'monthly'])->assertSessionHasErrors('bundle_id');
        $this->get(route('dashboard.plans.index'))->assertSee(__('owner.pending_approval'));
        $this->getJson(route('dashboard.plans.status'))->assertOk()->assertJson(['plan' => 'essential', 'pending' => true]);
        // Still Essential until approved.
        $this->assertFalse($this->enabled('offers'));
    }

    public function test_a_plan_at_or_below_the_current_one_cannot_be_requested(): void
    {
        $this->record('growth', ['amount' => 15]);
        $this->actingAs($this->owner);
        $this->post(route('dashboard.plans.request', $this->plan('essential')), ['period' => 'monthly'])->assertSessionHasErrors('bundle_id');
        $this->post(route('dashboard.plans.request', $this->plan('growth')), ['period' => 'monthly'])->assertSessionHasErrors('bundle_id');
        $this->post(route('dashboard.plans.request', $this->plan('premium')), ['period' => 'weekly'])->assertSessionHasErrors('period');
        $this->assertSame(0, $this->platform(fn () => ActivationRequest::count()));
    }

    public function test_receipt_can_be_required_and_only_images_or_pdf_are_accepted(): void
    {
        PaymentSettings::put(['en' => 'Pay by bank transfer', 'ar' => 'ادفع بتحويل بنكي', 'receipt_required' => true]);
        $this->actingAs($this->owner);
        $this->get(route('dashboard.plans.index'))->assertSee('Pay by bank transfer');
        $this->post(route('dashboard.plans.request', $this->plan('growth')), ['period' => 'monthly'])->assertSessionHasErrors('receipt');
        $this->post(route('dashboard.plans.request', $this->plan('growth')), [
            'period' => 'monthly', 'receipt' => UploadedFile::fake()->create('x.html', 2, 'text/html'),
        ])->assertSessionHasErrors('receipt');
        $this->assertSame(0, $this->platform(fn () => ActivationRequest::count()));
    }

    public function test_approval_switches_the_plan_at_once_and_rejection_keeps_current_access(): void
    {
        $essential = $this->record('essential');
        $service = app(ActivationService::class);

        // Rejected: Essential stays, the owner hears why.
        $req = $service->request($this->business, $this->plan('premium'), $this->owner, null, [], 'monthly');
        $service->reject($req, $this->admin, 'Payment not received');
        $this->assertTrue($this->enabled('google_review'));
        $this->assertFalse($this->enabled('loyalty_card'));
        $this->assertSame('active', $this->platform(fn () => $essential->fresh()->status));
        $this->assertSame(1, $this->owner->notifications()->where('type', ActivationDecided::class)->count());

        // Approved upgrade to Growth: Growth tools open immediately, Premium stays locked, Essential is replaced.
        $req = $service->request($this->business, $this->plan('growth'), $this->owner, null, [], 'monthly');
        $this->actingAs($this->admin)->get(route('admin.requests.show', $req))->assertOk()->assertSee('15.00 USD');
        $this->post(route('admin.requests.approve', $req), [
            'period' => 'monthly', 'starts_at' => now()->toDateString(), 'expires_at' => now()->addMonth()->toDateString(), 'amount' => 15, 'currency' => 'USD',
        ])->assertRedirect();
        $this->assertTrue($this->enabled('offers'));
        $this->assertTrue($this->enabled('google_review'));
        $this->assertFalse($this->enabled('loyalty_card'));
        $this->assertSame('cancelled', $this->platform(fn () => $essential->fresh()->status));
        $this->assertSame('growth', app(EntitlementService::class)->currentPlan($this->business)->key);

        // Same session, no sign-out: the owner's next request already sees Growth.
        $this->actingAs($this->owner)->getJson(route('dashboard.plans.status'))->assertJson(['plan' => 'growth', 'pending' => false, 'request_status' => 'approved']);
        $this->get(route('dashboard.marketing.offers'))->assertOk();
    }

    public function test_expiry_suspends_only_when_no_other_plan_is_open_and_keeps_data(): void
    {
        $sub = $this->record('growth', ['amount' => 15, 'expires_at' => now()->addHour(), 'grace_days' => 0]);
        $this->travel(2)->hours();
        app(SubscriptionService::class)->sweep();
        $this->assertSame('expired', $this->platform(fn () => $sub->fresh())->status);
        $this->assertFalse($this->enabled('offers'));
        $this->assertSame('base_plan_expired', $this->business->fresh()->suspension_cause);
        $this->assertSame(1, $this->platform(fn () => Subscription::count()));

        // A new plan reactivates the business.
        $this->record('essential', ['starts_at' => now()]);
        $this->assertNull($this->business->fresh()->suspension_cause);
    }

    public function test_staff_cannot_request_and_status_shows_only_their_business(): void
    {
        $staff = User::factory()->staff($this->business)->create();
        $this->actingAs($staff)->post(route('dashboard.plans.request', $this->plan('growth')), ['period' => 'monthly'])->assertForbidden();

        $other = Business::factory()->create();
        $theirOwner = User::factory()->owner($other)->create();
        app(ActivationService::class)->request($other, $this->plan('premium'), $theirOwner, null, [], 'monthly');

        $this->actingAs($this->owner)->getJson(route('dashboard.plans.status'))->assertJson(['plan' => null, 'pending' => false, 'request_id' => null]);
    }

    public function test_receipt_is_served_only_to_the_super_admin(): void
    {
        $this->actingAs($this->owner)->post(route('dashboard.plans.request', $this->plan('growth')), [
            'period' => 'monthly', 'receipt' => UploadedFile::fake()->create('r.pdf', 20, 'application/pdf'),
        ]);
        $req = $this->platform(fn () => ActivationRequest::firstOrFail());

        $this->get(route('admin.requests.receipt', $req))->assertForbidden();
        $this->actingAs($this->admin)->get(route('admin.requests.receipt', $req))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_legacy_subscriptions_keep_access_and_are_flagged_for_review(): void
    {
        // A pre-plans subscription (retired bundle) is kept as it was, and the Super Admin is asked to move it.
        $legacy = $this->platform(function () {
            $b = Bundle::create(['key' => 'loyalty', 'name_en' => 'Loyalty', 'name_ar' => 'الولاء', 'is_active' => false, 'sort' => 9]);
            $b->features()->sync(\App\Models\Feature::where('key', 'loyalty_card')->pluck('id'));

            return $b;
        });
        $this->assertNull($legacy->tier);
        $sub = app(SubscriptionService::class)->create($this->business, $legacy, [
            'period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3,
        ], $this->admin);
        $this->platform(fn () => $sub->forceFill(['review_flagged_at' => now(), 'review_note' => 'legacy_bundle'])->save());

        $this->assertTrue($this->enabled('loyalty_card'));
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee(__('admin.att_legacy'))->assertSee($this->business->name_en);
        $this->actingAs($this->owner)->get(route('dashboard.plans.index'))->assertOk()->assertSee(__('owner.legacy_review'));

        // Recording a plan replaces it and clears the flag.
        $this->record('premium', ['amount' => 25]);
        $this->assertSame('cancelled', $this->platform(fn () => $sub->fresh()->status));
        $this->assertNull($this->platform(fn () => $sub->fresh()->review_flagged_at));
        $this->assertTrue($this->enabled('loyalty_card'));
    }

    public function test_plans_page_renders_in_both_languages_and_on_phones(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $this->owner->forceFill(['locale' => $locale])->save();
            app()->setLocale($locale);
            $this->actingAs($this->owner)->get(route('dashboard.plans.index'))->assertOk()
                ->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false)
                ->assertSee(__('plans.groups.loyalty'))->assertSee(__('plans.b.19'))
                ->assertSee('<details', false); // mobile compare groups
        }
        $this->get('/dashboard/bundles')->assertRedirect('/dashboard/plans');
    }
}
