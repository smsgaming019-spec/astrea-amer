<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\FraudFlag;
use App\Models\LoyaltyCustomer;
use App\Models\LoyaltyReward;
use App\Models\LoyaltySetting;
use App\Models\LoyaltyVisit;
use App\Models\NfcCard;
use App\Models\Permission;
use App\Models\Prize;
use App\Models\RedemptionCode;
use App\Models\TapToken;
use App\Models\User;
use App\Notifications\LoyaltyAlert;
use App\Services\Loyalty\LoyaltyService;
use App\Services\SubscriptionService;
use App\Services\Tracking\CardService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Phase 6 — Bundle One: loyalty card, PIN, one point a day, 7th-visit game, codes, owner screens. */
class LoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private User $admin;

    private Business $business;

    private User $owner;

    private NfcCard $card;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut', 'default_locale' => 'en']);
        $this->owner = User::factory()->owner($this->business)->create();
        $this->unlock($this->business);
        $this->browser('a'); // like a real phone: the session cookie comes back on every request
        $this->card = app(CardService::class)->createBatch(1, ['purpose' => 'loyalty', 'chip_type' => 'ntag215', 'card_color' => 'white', 'form' => 'card'], $this->business, $this->admin)->first();
    }

    private function browser(string $letter): void
    {
        $this->withCookie(config('session.cookie'), str_repeat($letter, 40));
        $this->withCookie('astrea_dev', str_repeat($letter, 40)); // the phone's long-lived device id
    }

    private function unlock(Business $business): void
    {
        $bundle = $this->platform(fn () => Bundle::where('key', 'premium')->first());
        app(SubscriptionService::class)->create($business, $bundle, ['period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $this->admin);
    }

    private function prizes(Business $business, array $rows): void
    {
        app(TenantContext::class)->forBusiness($business->id, fn () => app(LoyaltyService::class)->savePrizes($business, $rows, $this->owner));
    }

    private function in(callable $fn, ?Business $b = null): mixed
    {
        return app(TenantContext::class)->forBusiness(($b ?? $this->business)->id, $fn);
    }

    /** Tap the card and follow to the clean loyalty page; returns the loyalty page URL. */
    private function tap(string $query = ''): string
    {
        $res = $this->withHeader('User-Agent', self::PHONE_UA)->get('/t/'.$this->card->uid.$query);
        $res->assertStatus(302);
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $tapUrl = $res->headers->get('Location');
        $this->assertStringContainsString('/loyalty/tap/', $tapUrl);
        $this->get($tapUrl)->assertRedirect(route('loyalty.show', $this->business->slug));

        return route('loyalty.show', $this->business->slug);
    }

    private function register(string $phone = '+96170111222', string $pin = '1234'): void
    {
        $this->tap();
        $this->post(route('loyalty.register', $this->business->slug), ['name' => 'Rana', 'phone' => $phone, 'pin' => $pin, 'pin_confirmation' => $pin])
            ->assertRedirect(route('loyalty.show', $this->business->slug))->assertSessionHas('loyalty_status', 'pending');
        $this->cashier();
    }

    private function checkIn(string $pin = '1234', string $phone = '+96170111222')
    {
        $this->tap();

        return $this->post(route('loyalty.check-in', $this->business->slug), ['phone' => $phone, 'pin' => $pin]);
    }

    /** The cashier confirms the purchase waiting for this customer (the only way a point is given). */
    private function cashier(?User $by = null): array
    {
        $claim = $this->in(fn () => \App\Models\LoyaltyClaim::where('status', 'pending')->latest('id')->firstOrFail());
        $result = app(LoyaltyService::class)->confirm($this->business, $claim, $by ?? $this->owner);
        $this->assertSame('confirmed', $result['status']);

        return $result;
    }

    private function customer(): LoyaltyCustomer
    {
        return $this->in(fn () => LoyaltyCustomer::firstOrFail());
    }

    private function nextDay(int $days): void
    {
        $this->travelTo(now()->addDays($days));
    }

    public function test_locked_bundle_shows_the_notice_and_issues_no_token(): void
    {
        // Downgrade to Growth: Premium is replaced, the loyalty card locks, its data stays.
        $growth = $this->platform(fn () => Bundle::where('key', 'growth')->first());
        app(SubscriptionService::class)->create($this->business, $growth, ['period' => 'monthly', 'amount' => 15, 'currency' => 'USD', 'starts_at' => now(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $this->admin);
        $this->assertFalse(app(\App\Services\EntitlementService::class)->isEnabled($this->business->fresh(), 'loyalty_card'));
        $this->withHeader('User-Agent', self::PHONE_UA)->get('/t/'.$this->card->uid)->assertOk()->assertSee(__('nfc.public.loyalty_not_ready'));
        $this->assertSame(0, $this->platform(fn () => TapToken::count()));
    }

    public function test_tap_issues_a_short_lived_single_use_token_bound_to_the_first_session(): void
    {
        $res = $this->withHeader('User-Agent', self::PHONE_UA)->get('/t/'.$this->card->uid);
        $tapUrl = $res->headers->get('Location');
        $token = $this->platform(fn () => TapToken::firstOrFail());
        $this->assertSame(64, strlen($token->token_hash));
        $this->assertStringNotContainsString($token->token_hash, $tapUrl); // only the hash is stored
        $this->assertEqualsWithDelta(60, $token->issued_at->diffInSeconds($token->expires_at), 1);

        $this->get($tapUrl)->assertRedirect(route('loyalty.show', $this->business->slug));
        $this->assertNotNull($this->platform(fn () => $token->fresh()->session_hash));

        // Another browser opening the same temporary URL gets nothing.
        $this->flushSession();
        $this->browser('b');
        $this->get($tapUrl)->assertStatus(410);
    }

    public function test_expired_token_cannot_be_claimed(): void
    {
        $tapUrl = $this->withHeader('User-Agent', self::PHONE_UA)->get('/t/'.$this->card->uid)->headers->get('Location');
        $this->travelTo(now()->addSeconds(61));
        $this->get($tapUrl)->assertStatus(410);
    }

    public function test_register_collects_the_first_point_and_hashes_the_pin(): void
    {
        $this->register();
        $c = $this->customer();
        $this->assertSame('+96170111222', $c->phone);
        $this->assertTrue(Hash::check('1234', $c->pin_hash));
        $this->assertStringNotContainsString('1234', $c->pin_hash);
        $this->assertSame(1, $this->in(fn () => LoyaltyVisit::count()));
        $this->get(route('loyalty.show', $this->business->slug))->assertSee('1 of 7 points');
    }

    public function test_remembered_phone_needs_only_the_pin(): void
    {
        $this->register();
        $this->nextDay(1);
        $this->withCookie('astrea_lp_'.$this->business->id, '+96170111222');
        $this->tap();
        $this->get(route('loyalty.show', $this->business->slug))->assertSee('•••222', false);
        $this->post(route('loyalty.check-in', $this->business->slug), ['pin' => '1234'])->assertSessionHas('loyalty_status', 'pending');
        $this->cashier();
    }

    public function test_registration_without_a_tap_opens_an_empty_card(): void
    {
        $this->post(route('loyalty.register', $this->business->slug), ['name' => 'Rana', 'phone' => '+96170111222', 'pin' => '1234', 'pin_confirmation' => '1234'])->assertSessionHas('loyalty_status', 'registered');
        $this->assertSame([1, 0, 0], $this->in(fn () => [LoyaltyCustomer::count(), LoyaltyVisit::count(), \App\Models\LoyaltyClaim::count()]));
    }

    public function test_one_point_per_day_however_many_taps(): void
    {
        $this->register();
        $this->checkIn()->assertSessionHas('loyalty_status', 'already');
        $this->checkIn()->assertSessionHas('loyalty_status', 'already');
        $this->assertSame(1, $this->in(fn () => LoyaltyVisit::count()));
        // A second tap within 10 minutes is a review signal.
        $this->assertTrue($this->in(fn () => FraudFlag::where('type', 'rapid_repeat')->exists()));

        $this->nextDay(1);
        $this->checkIn()->assertSessionHas('loyalty_status', 'pending');
        $this->cashier();
        $this->assertSame(2, $this->in(fn () => LoyaltyVisit::count()));
    }

    public function test_day_is_counted_in_the_business_timezone(): void
    {
        $this->travelTo(now('Asia/Beirut')->setTime(23, 50)->utc());
        $this->register();
        $this->travelTo(now()->addMinutes(20)); // just after midnight in Beirut
        $this->checkIn()->assertSessionHas('loyalty_status', 'pending');
        $this->cashier();
        $this->assertSame(2, $this->in(fn () => LoyaltyVisit::count()));
    }

    public function test_a_used_token_cannot_give_a_second_point_and_point_needs_a_token(): void
    {
        $this->register();
        $this->nextDay(1);
        // No new tap: the old token was used.
        $this->post(route('loyalty.check-in', $this->business->slug), ['phone' => '+96170111222', 'pin' => '1234'])->assertSessionHas('loyalty_status', 'expired');
        $this->assertSame(1, $this->in(fn () => LoyaltyVisit::count()));
    }

    public function test_wrong_pin_five_times_locks_and_owner_reset_gives_temporary_pin(): void
    {
        $this->register();
        $this->nextDay(1);
        for ($i = 0; $i < 4; $i++) {
            $this->checkIn('9999')->assertSessionHasErrors('pin');
        }
        $this->checkIn('9999')->assertSessionHasErrors(['pin' => __('loyalty.public.locked', ['minutes' => 10])]);
        $this->assertTrue($this->customer()->isLocked());
        // Even the right PIN is refused while locked.
        $this->checkIn('1234')->assertSessionHasErrors('pin');

        // Owner resets: temporary PIN shown once, logged, lock lifted.
        $this->actingAs($this->owner);
        $res = $this->post(route('dashboard.loyalty.reset-pin', $this->customer()));
        $pin = session('temporary_pin');
        $this->assertMatchesRegularExpression('/^\d{4}$/', $pin);
        $this->assertTrue(AuditLog::where('action', 'loyalty.pin_reset')->exists());
        $this->assertStringNotContainsString($pin, json_encode(AuditLog::where('action', 'loyalty.pin_reset')->first()->toArray()));
        auth()->logout();

        // The customer must choose a new PIN, then the point is added.
        $this->checkIn($pin)->assertRedirect(route('loyalty.show', $this->business->slug));
        $this->get(route('loyalty.show', $this->business->slug))->assertSee(__('loyalty.public.new_pin_title'));
        $this->post(route('loyalty.pin', $this->business->slug), ['pin' => '4321', 'pin_confirmation' => '4321'])->assertSessionHas('loyalty_status', 'pending');
        $this->cashier();
        $this->assertFalse($this->customer()->pin_is_temporary);
        $this->assertTrue(Hash::check('4321', $this->customer()->pin_hash));
    }

    public function test_seventh_visit_earns_one_reward_and_the_counter_restarts(): void
    {
        $this->prizes($this->business, [['name_en' => 'Coffee', 'name_ar' => 'قهوة', 'probability' => '100', 'stock' => '5', 'is_active' => 1]]);
        $this->register();
        for ($d = 1; $d <= 6; $d++) {
            $this->nextDay(1);
            $this->checkIn()->assertSessionHas('loyalty_status', 'pending');
        $this->cashier();
        }
        $this->assertSame(1, $this->in(fn () => LoyaltyReward::count()));
        $reward = $this->in(fn () => LoyaltyReward::first());
        $this->assertSame('awaiting_choice', $reward->status);

        // The server decides; the response tells the animation where to stop.
        $json = $this->postJson(route('loyalty.play', $this->business->slug), ['game' => 'wheel'])->assertOk()->json();
        $this->assertSame('Coffee', $json['prize']);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{8}$/', $json['code']);
        $this->assertSame(4, $this->in(fn () => Prize::first()->stock_remaining));

        // Replaying the request (reload during the spin) returns the same decision, never a second roll.
        $again = $this->postJson(route('loyalty.play', $this->business->slug), ['game' => 'scratch'])->assertOk()->json();
        $this->assertSame([$json['prize'], $json['code']], [$again['prize'], $again['code']]);
        $this->assertSame(4, $this->in(fn () => Prize::first()->stock_remaining));
        $this->assertSame(1, $this->in(fn () => RedemptionCode::count()));

        // 8th visit starts round 2 at 1 of 7.
        $this->nextDay(1);
        $this->checkIn()->assertSessionHas('loyalty_status', 'pending');
        $this->cashier();
        $last = $this->in(fn () => LoyaltyVisit::latest('id')->first());
        $this->assertSame([2, 1], [$last->cycle_no, $last->visit_no]);
    }

    public function test_probabilities_must_total_100_and_changes_are_logged(): void
    {
        $this->actingAs($this->owner);
        $this->put(route('dashboard.loyalty.prizes.save'), ['prizes' => [
            ['name_en' => 'A', 'probability' => '60', 'is_active' => 1],
            ['name_en' => 'B', 'probability' => '30', 'is_active' => 1],
        ]])->assertSessionHasErrors('prizes');
        $this->assertSame(0, $this->in(fn () => Prize::count()));

        $this->put(route('dashboard.loyalty.prizes.save'), ['prizes' => [
            ['name_en' => 'A', 'probability' => '60.5', 'is_active' => 1, 'stock' => '3'],
            ['name_en' => 'Thanks', 'probability' => '39.5', 'is_active' => 1, 'is_no_prize' => 1],
        ]])->assertRedirect(route('dashboard.loyalty.prizes'));
        $this->assertSame([6050, 3950], $this->in(fn () => Prize::orderBy('sort')->pluck('probability_bp')->all()));
        $this->assertTrue(AuditLog::where('action', 'loyalty.prizes_updated')->exists());
    }

    public function test_out_of_stock_prizes_stop_and_owner_is_alerted_when_all_are_gone(): void
    {
        Notification::fake();
        $this->prizes($this->business, [['name_en' => 'Cake', 'probability' => '100', 'stock' => '1', 'is_active' => 1]]);
        $service = app(LoyaltyService::class);
        $customers = [];
        foreach (['+96171000001', '+96171000002'] as $phone) {
            $customers[] = $this->in(function () use ($phone) {
                $c = new LoyaltyCustomer;
                $c->forceFill(['business_id' => $this->business->id, 'name' => 'C', 'phone' => $phone, 'pin_hash' => Hash::make('1111'), 'registered_at' => now()])->save();
                $r = new LoyaltyReward;
                $r->forceFill(['business_id' => $this->business->id, 'loyalty_customer_id' => $c->id, 'cycle_no' => 1, 'earned_at' => now()])->save();

                return $r;
            });
        }
        $first = $service->play($this->business, $customers[0], 'wheel');
        $this->assertSame('decided', $first['status']);
        $this->assertSame(0, $this->in(fn () => Prize::first()->stock_remaining));
        Notification::assertSentTo($this->owner, LoyaltyAlert::class, fn ($n) => $n->alert === 'no_prizes');

        $second = $service->play($this->business, $customers[1], 'scratch');
        $this->assertSame('no_prizes', $second['status']);
        $this->assertSame('awaiting_choice', $this->in(fn () => $customers[1]->fresh()->status)); // the prize is kept for later
    }

    public function test_no_prize_entry_issues_no_code(): void
    {
        $this->prizes($this->business, [['name_en' => 'Thank you', 'probability' => '100', 'is_active' => 1, 'is_no_prize' => 1]]);
        $reward = $this->in(function () {
            $c = new LoyaltyCustomer;
            $c->forceFill(['business_id' => $this->business->id, 'name' => 'C', 'phone' => '+96171000003', 'pin_hash' => Hash::make('1111'), 'registered_at' => now()])->save();
            $r = new LoyaltyReward;
            $r->forceFill(['business_id' => $this->business->id, 'loyalty_customer_id' => $c->id, 'cycle_no' => 1, 'earned_at' => now()])->save();

            return $r;
        });
        app(LoyaltyService::class)->play($this->business, $reward, 'wheel');
        $this->assertSame(0, $this->in(fn () => RedemptionCode::count()));
    }

    public function test_redemption_code_works_once_and_only_for_its_business(): void
    {
        $this->prizes($this->business, [['name_en' => 'Coffee', 'probability' => '100', 'is_active' => 1]]);
        $reward = $this->in(function () {
            $c = new LoyaltyCustomer;
            $c->forceFill(['business_id' => $this->business->id, 'name' => 'Rana', 'phone' => '+96171000004', 'pin_hash' => Hash::make('1111'), 'registered_at' => now()])->save();
            $r = new LoyaltyReward;
            $r->forceFill(['business_id' => $this->business->id, 'loyalty_customer_id' => $c->id, 'cycle_no' => 1, 'earned_at' => now()])->save();

            return $r;
        });
        $code = app(LoyaltyService::class)->play($this->business, $reward, 'scratch')['reward']->code->code;

        // Another business's owner cannot redeem it.
        $other = Business::factory()->create();
        $this->unlock($other);
        $otherOwner = User::factory()->owner($other)->create();
        $this->actingAs($otherOwner)->post(route('dashboard.loyalty.redeem.store'), ['code' => $code])
            ->assertSessionHas('redeem_result', fn ($r) => $r['status'] === 'unknown');

        $this->actingAs($this->owner)->post(route('dashboard.loyalty.redeem.store'), ['code' => strtolower($code)])
            ->assertSessionHas('redeem_result', fn ($r) => $r['status'] === 'redeemed' && $r['prize'] === 'Coffee');
        $this->post(route('dashboard.loyalty.redeem.store'), ['code' => $code])
            ->assertSessionHas('redeem_result', fn ($r) => $r['status'] === 'already');
        $this->assertSame('redeemed', $this->in(fn () => $reward->fresh()->status));
        $this->assertSame(1, AuditLog::where('action', 'loyalty.code_redeemed')->count());
    }

    public function test_several_accounts_on_one_phone_are_refused_in_normal_mode(): void
    {
        $this->in(fn () => app(LoyaltyService::class)->settings($this->business)->forceFill(['max_accounts_per_device' => 1])->save());
        $this->register('+96170000001');
        $this->post(route('loyalty.forget', $this->business->slug));
        $this->tap();
        $this->post(route('loyalty.register', $this->business->slug), ['name' => 'Other', 'phone' => '+96170000002', 'pin' => '2222', 'pin_confirmation' => '2222'])
            ->assertSessionHas('loyalty_status', 'refused_device');
        $this->assertSame(1, $this->in(fn () => LoyaltyVisit::count()));
        $this->assertTrue($this->in(fn () => FraudFlag::where('type', 'multi_account_device')->exists()));
    }

    public function test_strict_mode_refuses_replayed_chip_counter_and_qr(): void
    {
        $this->in(fn () => app(LoyaltyService::class)->settings($this->business)->forceFill(['strictness' => 'strict'])->save());
        $this->withHeader('User-Agent', self::PHONE_UA)->get('/t/'.$this->card->uid.'?c=00000A')->assertStatus(302);
        $this->withHeader('User-Agent', self::PHONE_UA)->get('/t/'.$this->card->uid.'?c=00000A')->assertStatus(403);
        $this->withHeader('User-Agent', self::PHONE_UA)->get('/q/'.$this->card->uid)->assertStatus(403);
        $this->assertSame(2, $this->in(fn () => FraudFlag::count()));
    }

    public function test_location_outside_radius_is_refused_in_strict_and_flagged_otherwise(): void
    {
        $this->in(fn () => app(LoyaltyService::class)->settings($this->business)->forceFill(['location_check' => true, 'latitude' => 33.8938, 'longitude' => 35.5018, 'radius_m' => 100])->save());
        $this->register();
        $this->nextDay(1);
        $this->tap();
        $this->post(route('loyalty.check-in', $this->business->slug), ['phone' => '+96170111222', 'pin' => '1234', 'lat' => 34.5, 'lng' => 36.0, 'accuracy' => 10])
            ->assertSessionHas('loyalty_status', 'pending');
        $this->cashier(); // normal: point added, signal for review
        $this->assertTrue($this->in(fn () => FraudFlag::where('type', 'location_mismatch')->exists()));

        $this->in(fn () => LoyaltySetting::find($this->business->id)->forceFill(['strictness' => 'strict'])->save());
        $this->nextDay(1);
        $this->tap();
        $this->post(route('loyalty.check-in', $this->business->slug), ['phone' => '+96170111222', 'pin' => '1234', 'lat' => 34.5, 'lng' => 36.0, 'accuracy' => 10])
            ->assertSessionHas('loyalty_status', 'refused_location');
        $this->assertSame(2, $this->in(fn () => LoyaltyVisit::count()));
    }

    public function test_loyalty_qr_works_like_a_tap_and_the_owner_sees_their_link(): void
    {
        $this->actingAs($this->owner)->get(route('dashboard.loyalty.index'))->assertOk()->assertSee(__('loyalty.owner.link_title'));
        $qr = $this->platform(fn () => \App\Models\QrCode::where('purpose', 'loyalty')->firstOrFail());
        auth()->logout();
        $this->withHeader('User-Agent', self::PHONE_UA)->get('/q/'.$qr->code)->assertRedirectContains('/loyalty/tap/');
    }

    public function test_owner_screens_render_in_both_languages_and_staff_need_permissions(): void
    {
        $this->register();
        foreach (['en', 'ar'] as $locale) {
            $this->owner->forceFill(['locale' => $locale])->save();
            $this->actingAs($this->owner);
            foreach (['index', 'customers', 'prizes', 'redeem', 'review', 'settings'] as $page) {
                $this->get(route('dashboard.loyalty.'.$page))->assertOk()->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false);
            }
            $this->get(route('dashboard.loyalty.customer', $this->customer()))->assertOk()->assertSee('Rana');
        }

        $staff = User::factory()->staff($this->business)->create();
        $this->actingAs($staff)->get(route('dashboard.loyalty.index'))->assertForbidden();
        $staff->permissions()->attach(Permission::where('key', 'redemptions.redeem')->value('id'));
        $this->actingAs($staff->fresh())->get(route('dashboard.loyalty.redeem'))->assertOk();
        $this->get(route('dashboard.loyalty.customers'))->assertForbidden();
        $this->get(route('dashboard.loyalty.prizes'))->assertForbidden();
        $this->get(route('dashboard.loyalty.settings'))->assertForbidden();
        $this->post(route('dashboard.loyalty.reset-pin', $this->customer()))->assertForbidden();
    }

    public function test_owner_cannot_see_another_business_customers(): void
    {
        $this->register();
        $other = Business::factory()->create();
        $this->unlock($other);
        $otherOwner = User::factory()->owner($other)->create();
        $this->actingAs($otherOwner)->get(route('dashboard.loyalty.customer', $this->customer()))->assertNotFound();
        $this->get(route('dashboard.loyalty.customers'))->assertOk()->assertDontSee('+96170111222');
    }

    public function test_locked_bundle_blocks_dashboard_and_customer_pages(): void
    {
        $other = Business::factory()->create();
        $otherOwner = User::factory()->owner($other)->create();
        $this->actingAs($otherOwner)->get(route('dashboard.loyalty.index'))->assertForbidden();
        auth()->logout();
        $this->get(route('loyalty.show', $other->slug))->assertNotFound();
    }

    public function test_settings_are_validated_and_logged(): void
    {
        $this->actingAs($this->owner);
        $this->put(route('dashboard.loyalty.settings.save'), ['strictness' => 'strict', 'token_ttl_seconds' => 90, 'pin_lock_minutes' => 10, 'max_accounts_per_device' => 2, 'radius_m' => 150])
            ->assertSessionHasErrors('token_ttl_seconds');
        $this->put(route('dashboard.loyalty.settings.save'), ['strictness' => 'strict', 'token_ttl_seconds' => 30, 'pin_lock_minutes' => 5, 'max_accounts_per_device' => 3, 'radius_m' => 150, 'location_check' => 1])
            ->assertSessionHasErrors('latitude');
        $this->put(route('dashboard.loyalty.settings.save'), ['strictness' => 'strict', 'token_ttl_seconds' => 30, 'pin_lock_minutes' => 5, 'max_accounts_per_device' => 3, 'radius_m' => 150])
            ->assertRedirect(route('dashboard.loyalty.settings'));
        $this->assertSame('strict', $this->in(fn () => LoyaltySetting::find($this->business->id)->strictness));
        $this->assertTrue(AuditLog::where('action', 'loyalty.settings_updated')->exists());
    }

    public function test_customer_pages_are_branded_and_bilingual(): void
    {
        $this->tap();
        $this->get(route('loyalty.show', [$this->business->slug, 'lang' => 'ar']))->assertOk()->assertSee('dir="rtl"', false)->assertSee(__('loyalty.public.pin_title', [], 'ar'));
        $this->get(route('loyalty.show', [$this->business->slug, 'lang' => 'en']))->assertSee('autocomplete="off"', false);
    }
}
