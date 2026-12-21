<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\LoyaltyClaim;
use App\Models\LoyaltyCustomer;
use App\Models\LoyaltyReward;
use App\Models\LoyaltyVisit;
use App\Models\NfcCard;
use App\Models\Permission;
use App\Models\User;
use App\Services\Loyalty\LoyaltyService;
use App\Services\SubscriptionService;
use App\Services\Tracking\CardService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Unified brief part 4: a point is given only after a cashier confirms the purchase. */
class CashierLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private Business $business;

    private User $owner;

    private User $cashier;

    private NfcCard $card;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut', 'default_locale' => 'en']);
        $this->owner = User::factory()->owner($this->business)->create();
        $this->cashier = User::factory()->staff($this->business)->create(['name' => 'Sami Cashier']);
        $this->cashier->permissions()->attach(Permission::where('key', 'redemptions.redeem')->value('id'));
        $bundle = $this->platform(fn () => Bundle::where('key', 'premium')->first());
        app(SubscriptionService::class)->create($this->business, $bundle, ['period' => 'monthly', 'amount' => 25, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $admin);
        $this->withCookie(config('session.cookie'), str_repeat('a', 40));
        $this->withCookie('astrea_dev', str_repeat('a', 40));
        $this->card = app(CardService::class)->createBatch(1, ['purpose' => 'loyalty', 'chip_type' => 'ntag215', 'card_color' => 'white', 'form' => 'card'], $this->business, $admin)->first();
    }

    private function in(callable $fn): mixed
    {
        return app(TenantContext::class)->forBusiness($this->business->id, $fn);
    }

    private function tap(): void
    {
        $tapUrl = $this->withHeader('User-Agent', self::PHONE_UA)->get('/t/'.$this->card->uid)->headers->get('Location');
        $this->get($tapUrl)->assertRedirect(route('loyalty.show', $this->business->slug));
    }

    /** Customer side: tap + PIN (registers the first time). */
    private function ask(bool $first = false)
    {
        $this->tap();

        return $first
            ? $this->post(route('loyalty.register', $this->business->slug), ['name' => 'Rana', 'phone' => '+96170111222', 'pin' => '1234', 'pin_confirmation' => '1234'])
            : $this->post(route('loyalty.check-in', $this->business->slug), ['phone' => '+96170111222', 'pin' => '1234']);
    }

    private function claim(): LoyaltyClaim
    {
        return $this->in(fn () => LoyaltyClaim::latest('id')->firstOrFail());
    }

    private function asCashier(callable $fn): mixed
    {
        $this->actingAs($this->cashier);
        $out = $fn();
        $this->app['auth']->forgetGuards();

        return $out;
    }

    public function test_tap_and_pin_wait_for_the_cashier_and_only_the_cashier_gives_the_point(): void
    {
        $this->ask(true)->assertSessionHas('loyalty_status', 'pending');
        $claim = $this->claim();
        $this->assertSame(0, $this->in(fn () => LoyaltyVisit::count()));
        $this->assertMatchesRegularExpression('/^\d{4}$/', $claim->code);

        // The customer sees the code; the poll reports "pending".
        $this->get(route('loyalty.show', $this->business->slug))->assertOk()->assertSee(__('loyalty.public.waiting_title'))->assertSee($claim->code);
        $this->getJson(route('loyalty.claim', $this->business->slug))->assertOk()->assertExactJson(['state' => 'pending']);

        // Cashier screen lists it with name and code, then confirms.
        $this->asCashier(function () use ($claim) {
            $this->get(route('dashboard.loyalty.redeem'))->assertOk()->assertSee('Rana')->assertSee($claim->code)->assertSee(__('loyalty.owner.confirm_purchase'));
            $this->get(route('dashboard.loyalty.claims'))->assertOk()->assertSee($claim->code);
            $this->post(route('dashboard.loyalty.claims.confirm', $claim))->assertRedirect(route('dashboard.loyalty.redeem'))
                ->assertSessionHas('success', __('loyalty.owner.claim_status.confirmed', ['name' => 'Rana', 'n' => 1, 'max' => 7]));
        });

        $visit = $this->in(fn () => LoyaltyVisit::firstOrFail());
        $this->assertSame([$this->cashier->id, $claim->id], [$visit->confirmed_by, $visit->loyalty_claim_id]);
        $this->assertSame('confirmed', $claim->fresh()->status);
        $log = AuditLog::where('action', 'loyalty.purchase_confirmed')->firstOrFail();
        $this->assertSame($this->cashier->id, $log->actor_user_id);

        // The customer's screen moves on: confirmed, "1 of 7 points" and their history.
        $this->getJson(route('loyalty.claim', $this->business->slug))->assertExactJson(['state' => 'confirmed']);
        $this->get(route('loyalty.show', $this->business->slug))->assertSee(__('loyalty.public.status.collected'))->assertSee('1 of 7 points')->assertSee(__('loyalty.public.history'));

        // Confirming again changes nothing.
        $this->assertSame('decided', app(LoyaltyService::class)->confirm($this->business, $claim, $this->owner)['status']);
        $this->assertSame(1, $this->in(fn () => LoyaltyVisit::count()));
    }

    public function test_rejected_and_expired_requests_give_no_point(): void
    {
        $this->ask(true);
        $this->asCashier(fn () => $this->post(route('dashboard.loyalty.claims.reject', $this->claim()))->assertSessionHas('success', __('loyalty.owner.claim_status.rejected')));
        $this->get(route('loyalty.show', $this->business->slug))->assertSee(__('loyalty.public.status.rejected'));
        $this->assertTrue(AuditLog::where('action', 'loyalty.purchase_rejected')->exists());

        $this->ask()->assertSessionHas('loyalty_status', 'pending');
        $this->travelTo(now()->addMinutes(LoyaltyService::CLAIM_MINUTES + 1));
        $this->asCashier(function () {
            $this->get(route('dashboard.loyalty.claims'))->assertSee(__('loyalty.owner.cashier_none'));
            $this->post(route('dashboard.loyalty.claims.confirm', $this->claim()))->assertSessionHas('error', __('loyalty.owner.claim_status.expired'));
        });
        $this->get(route('loyalty.show', $this->business->slug))->assertSee(__('loyalty.public.status.claim_expired'));
        $this->assertSame(0, $this->in(fn () => LoyaltyVisit::count()));
    }

    public function test_one_point_per_local_day_even_with_two_waiting_requests(): void
    {
        $this->ask(true);
        $first = $this->claim();
        // A second request on the same day (another phone / tab) — forced past the "one live request" rule.
        $customer = $this->in(fn () => LoyaltyCustomer::firstOrFail());
        $second = $this->in(function () use ($customer) {
            $c = new LoyaltyClaim;
            $c->forceFill(['business_id' => $this->business->id, 'loyalty_customer_id' => $customer->id, 'code' => '9999', 'status' => 'pending', 'requested_at' => now(), 'expires_at' => now()->addMinutes(5)])->save();

            return $c;
        });
        $svc = app(LoyaltyService::class);
        $this->assertSame('confirmed', $svc->confirm($this->business, $first, $this->cashier)['status']);
        $this->assertSame('already', $svc->confirm($this->business, $second, $this->owner)['status']);
        $this->assertSame(1, $this->in(fn () => LoyaltyVisit::count()));

        // Same customer taps again today: told "already", no new request.
        $this->ask()->assertSessionHas('loyalty_status', 'already');
        $this->assertSame(2, $this->in(fn () => LoyaltyClaim::count()));

        // A new tap while one is waiting reuses the same request and code.
        $this->travelTo(now()->addDay());
        $this->ask();
        $code = $this->claim()->code;
        $this->ask();
        $this->assertSame(3, $this->in(fn () => LoyaltyClaim::count()));
        $this->assertSame($code, $this->claim()->code);
    }

    public function test_seven_confirmed_points_give_exactly_one_game_credit(): void
    {
        $this->ask(true);
        for ($d = 0; $d < 7; $d++) {
            if ($d > 0) {
                $this->travelTo(now()->addDay());
                $this->ask();
            }
            $result = app(LoyaltyService::class)->confirm($this->business, $this->claim(), $this->cashier);
            $this->assertSame('confirmed', $result['status']);
        }
        $this->assertSame(1, $this->in(fn () => LoyaltyReward::count()));
        $this->assertSame('awaiting_choice', $this->in(fn () => LoyaltyReward::first())->status);
        // Unique (customer, cycle): a duplicate credit is refused by the database.
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->in(fn () => (new LoyaltyReward)->forceFill(['business_id' => $this->business->id, 'loyalty_customer_id' => LoyaltyCustomer::first()->id, 'cycle_no' => 1, 'earned_at' => now(), 'status' => 'awaiting_choice'])->save());
    }

    public function test_cashier_check_shows_points_and_who_confirmed(): void
    {
        $this->ask(true);
        app(LoyaltyService::class)->confirm($this->business, $this->claim(), $this->cashier);
        $this->asCashier(function () {
            $this->get(route('dashboard.loyalty.redeem', ['phone' => '+961 70 111 222']))->assertOk()
                ->assertSee('1 of 7 points')->assertSee(__('loyalty.owner.confirmed_by', ['name' => 'Sami Cashier']));
            $this->get(route('dashboard.loyalty.redeem', ['phone' => '+96100000000']))->assertSee(__('loyalty.owner.check_unknown'));
        });
    }

    public function test_permissions_isolation_and_demo(): void
    {
        $this->ask(true);
        $claim = $this->claim();

        // Staff without the cashier permission cannot confirm.
        $plain = User::factory()->staff($this->business)->create();
        $this->actingAs($plain)->post(route('dashboard.loyalty.claims.confirm', $claim))->assertForbidden();

        // Another business's cashier cannot see or confirm it.
        $other = Business::factory()->create();
        app(SubscriptionService::class)->create($other, $this->platform(fn () => Bundle::where('key', 'premium')->first()), ['period' => 'monthly', 'amount' => 25, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], User::where('role', 'super_admin')->first());
        $otherOwner = User::factory()->owner($other)->create();
        $this->actingAs($otherOwner)->post(route('dashboard.loyalty.claims.confirm', $claim))->assertNotFound();
        $this->actingAs($otherOwner)->get(route('dashboard.loyalty.redeem'))->assertOk()->assertDontSee('Rana');
        $this->assertSame('pending', $claim->fresh()->status);

        // A demo business never gives a real point.
        $this->business->forceFill(['is_demo' => true])->save();
        $this->assertSame('demo', app(LoyaltyService::class)->confirm($this->business->fresh(), $claim, $this->owner)['status']);
        $this->assertSame(0, $this->in(fn () => LoyaltyVisit::count()));
    }

    public function test_customer_and_cashier_screens_in_both_languages(): void
    {
        $this->ask(true);
        $this->get(route('loyalty.show', [$this->business->slug, 'lang' => 'ar']))->assertSee('dir="rtl"', false)->assertSee(__('loyalty.public.waiting_title', [], 'ar'));
        $this->cashier->forceFill(['locale' => 'ar'])->save();
        $this->asCashier(fn () => $this->get(route('dashboard.loyalty.redeem'))->assertOk()->assertSee('dir="rtl"', false)->assertSee(__('loyalty.owner.confirm_purchase', [], 'ar')));
    }
}
