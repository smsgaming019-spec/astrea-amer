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

/** Master brief, Phases 4 and 5: My Loyalty Card from the website (looking never gives a point) and the staff phone page. */
class LoyaltyCardAndStaffAppTest extends TestCase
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

    private function points(): array
    {
        return $this->in(fn () => [\App\Models\LoyaltyVisit::count(), LoyaltyClaim::count()]);
    }

    private function join(array $over = [])
    {
        return $this->post(route('loyalty.register', $this->business->slug), $over + ['name' => 'Rana', 'phone' => '+96170111222', 'pin' => '1234', 'pin_confirmation' => '1234', 'keep' => 1]);
    }

    private function cardCookie($response): string
    {
        return $response->getCookie('astrea_card_'.$this->business->id)->getValue();
    }

    public function test_card_opens_from_the_website_and_looking_never_gives_a_point(): void
    {
        $url = route('loyalty.show', $this->business->slug);
        $this->get($url)->assertOk()->assertSee(__('loyalty.public.my_card'))->assertSee(__('loyalty.public.open_card'));
        $cookie = $this->cardCookie($this->join()->assertSessionHas('loyalty_status', 'registered'));

        // Weeks later, a new browser session: still signed in to look, still zero points and no request.
        $this->travel(20)->days();
        $this->flushSession();
        $this->withCookie('astrea_card_'.$this->business->id, $cookie);
        for ($i = 0; $i < 3; $i++) {
            $this->get($url)->assertOk()->assertSee('0 of 7 points')->assertSee(__('loyalty.public.how_point'));
        }
        $this->assertSame([0, 0], $this->points());

        // A real tap still asks for the PIN, even on a signed-in phone.
        $this->tap();
        $this->get($url)->assertSee(__('loyalty.public.pin_title'))->assertDontSee('0 of 7 points');
        $this->assertSame([0, 0], $this->points());
    }

    public function test_sign_in_needs_the_pin_and_does_not_reveal_who_is_registered(): void
    {
        $this->join(['keep' => 0]);
        $this->flushSession();
        $url = route('loyalty.sign-in', $this->business->slug);
        $wrong = $this->post($url, ['phone' => '+96170111222', 'pin' => '9999'])->assertSessionHasErrors('pin');
        $a = session('errors')->first('pin');
        $this->post($url, ['phone' => '+96170999999', 'pin' => '9999'])->assertSessionHasErrors('pin');
        $this->assertSame($a, session('errors')->first('pin'));
        $this->post($url, ['phone' => '+96170111222', 'pin' => '1234'])->assertSessionHasNoErrors();
        $this->get(route('loyalty.show', $this->business->slug))->assertSee('0 of 7 points');
        $this->assertSame([0, 0], $this->points());
    }

    public function test_guessing_a_pin_from_afar_stops_after_ten_tries_a_day_but_the_counter_still_works(): void
    {
        $this->join(['keep' => 0]);
        $url = route('loyalty.sign-in', $this->business->slug);
        for ($i = 0; $i < 10; $i++) {
            $this->travel(20)->minutes(); // past every short lock
            $this->post($url, ['phone' => '+96170111222', 'pin' => '9999'])->assertSessionHasErrors('pin');
        }
        $this->travel(20)->minutes();
        $this->post($url, ['phone' => '+96170111222', 'pin' => '1234'])->assertSessionHasErrors('pin');
        $this->ask()->assertSessionHas('loyalty_status', 'pending');
    }

    public function test_new_pin_block_or_forged_cookie_ends_the_signed_in_phone(): void
    {
        $cookie = $this->cardCookie($this->join());
        $url = route('loyalty.show', $this->business->slug);
        $see = function (string $value) use ($url) {
            $this->flushSession();

            return $this->withCookie('astrea_card_'.$this->business->id, $value)->get($url)->assertOk();
        };
        $this->travel(11)->minutes(); // past the short session, so only the cookie decides
        $see($cookie)->assertSee('0 of 7 points');
        $id = explode('.', $cookie)[0];
        $see($id.'.'.str_repeat('a', 32))->assertDontSee('0 of 7 points');
        $see($id)->assertDontSee('0 of 7 points');

        $c = $this->in(fn () => \App\Models\LoyaltyCustomer::first());
        $loyalty = app(\App\Services\Loyalty\LoyaltyService::class);
        $this->in(fn () => $loyalty->setBlocked($c, true, $this->cashier));
        $see($cookie)->assertDontSee('0 of 7 points');
        $this->in(fn () => $loyalty->setBlocked($c, false, $this->cashier));
        $this->in(fn () => $loyalty->resetPin($c, $this->cashier));
        $see($cookie)->assertDontSee('0 of 7 points');
    }

    public function test_staff_page_shows_waiting_customers_and_confirms_one_point(): void
    {
        $this->ask(true);
        $claim = $this->claim();
        $this->asCashier(function () use ($claim) {
            $this->get(route('staff.home'))->assertOk()->assertSee($this->business->label)->assertSee($this->cashier->name)->assertSee($claim->code)->assertSee('app.webmanifest');
            $this->get(route('staff.claims'))->assertOk()->assertSee('data-claim="'.$claim->id.'"', false)->assertDontSee('<html', false);
            $this->post(route('dashboard.loyalty.claims.confirm', $claim), ['screen' => 'staff'])->assertRedirect(route('staff.home'));
            $this->post(route('dashboard.loyalty.claims.confirm', $claim), ['screen' => 'staff'])->assertRedirect(route('staff.home'))->assertSessionHas('error');
            $this->post(route('dashboard.loyalty.redeem.store'), ['code' => 'NOPE1234', 'screen' => 'staff'])->assertRedirect(route('staff.home'));
            $this->get(route('staff.claims'))->assertSee(__('loyalty.owner.cashier_none'));
        });
        $this->assertSame([1, 1], $this->points());
    }

    public function test_staff_page_is_closed_to_others_and_other_businesses(): void
    {
        $this->ask(true);
        $claim = $this->claim();
        $this->get(route('staff.home'))->assertRedirect(route('login'));
        $plain = User::factory()->staff($this->business)->create();
        $this->actingAs($plain)->get(route('staff.home'))->assertForbidden();

        $other = Business::factory()->create();
        $owner = User::factory()->owner($other)->create();
        $this->actingAs($owner)->get(route('staff.home'))->assertForbidden(); // plan without loyalty
        $this->actingAs($owner)->post(route('dashboard.loyalty.claims.confirm', $claim), ['screen' => 'staff']);
        $this->assertSame([0, 1], $this->points());
    }

    public function test_signing_in_from_the_staff_page_returns_to_it(): void
    {
        $this->cashier->forceFill(['password' => \Illuminate\Support\Facades\Hash::make('Counter-Pass-91')])->save();
        $this->get(route('staff.home'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $this->cashier->email, 'password' => 'Counter-Pass-91'])->assertRedirect(route('staff.home'));
    }

    public function test_manifest_can_be_installed_and_holds_no_business_data(): void
    {
        $m = $this->get(route('staff.manifest'))->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->json();
        $this->assertSame(['/staff', 'standalone'], [$m['start_url'], $m['display']]);
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
    }
}
