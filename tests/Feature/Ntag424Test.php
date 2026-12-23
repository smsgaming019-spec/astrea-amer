<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\LoyaltyClaim;
use App\Models\LoyaltyVisit;
use App\Models\Ntag424Chip;
use App\Models\Ntag424Link;
use App\Models\TapToken;
use App\Models\User;
use App\Services\Loyalty\Ntag424Verifier;
use App\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Owner request 2026-12-23: NTAG 424 DNA loyalty link, a new signed address on every tap, each works once. */
class Ntag424Test extends TestCase
{
    use RefreshDatabase;

    private const UA = ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)'];

    private User $admin;

    private Business $business;

    private Ntag424Link $link;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = $this->premium();
        $this->link = app(Ntag424Verifier::class)->ensureLink($this->business);
    }

    private function premium(): Business
    {
        $b = Business::factory()->create(['default_locale' => 'en']);
        app(SubscriptionService::class)->create($b, $this->platform(fn () => Bundle::where('key', 'premium')->first()), ['period' => 'monthly', 'amount' => 25, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $this->admin);

        return $b;
    }

    /** What a real chip does on a tap: encrypt ID + counter, sign them. */
    private function chip(int $counter, string $uid = '04DE5F1EACC040', ?Ntag424Link $link = null): string
    {
        $link ??= $this->link;
        $body = hex2bin($uid).substr(pack('V', $counter), 0, 3);
        $d = openssl_encrypt("\xC7".$body.random_bytes(5), 'aes-128-cbc', hex2bin($link->keys['meta']), OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));
        $full = Ntag424Verifier::cmac(Ntag424Verifier::cmac(hex2bin($link->keys['file']), "\x3C\xC3\x00\x01\x00\x80".$body), '');
        $m = implode('', array_map(fn ($i) => $full[$i], range(1, 15, 2)));

        return $link->url().'?d='.strtoupper(bin2hex($d)).'&m='.strtoupper(bin2hex($m));
    }

    private function open(string $url)
    {
        return $this->withHeaders(self::UA)->get($url);
    }

    private function tokens(): int
    {
        return $this->platform(fn () => TapToken::count());
    }

    public function test_official_examples_are_read_correctly(): void
    {
        // RFC 4493 AES-CMAC examples (empty, one block, 40 bytes).
        $k = hex2bin('2b7e151628aed2a6abf7158809cf4f3c');
        $msg = hex2bin('6bc1bee22e409f96e93d7e117393172aae2d8a571e03ac9c9eb76fac45af8e5130c81c46a35ce411');
        $this->assertSame('bb1d6929e95937287fa37d129b756746', bin2hex(Ntag424Verifier::cmac($k, '')));
        $this->assertSame('070a16b46b4d4144f79bdd9dd04a287c', bin2hex(Ntag424Verifier::cmac($k, substr($msg, 0, 16))));
        $this->assertSame('dfa66747de9ae63030ca32611497c827', bin2hex(Ntag424Verifier::cmac($k, $msg)));

        // NXP AN12196 example chip: factory keys, tap number 61.
        $zero = (new Ntag424Link)->forceFill(['keys' => ['meta' => str_repeat('0', 32), 'file' => str_repeat('0', 32)]]);
        $this->assertSame(['04DE5F1EACC040', 61], app(Ntag424Verifier::class)->read($zero, 'EF963FF7828658A599F3041510671E88', '94EED9EE65337086'));
    }

    public function test_every_tap_opens_the_loyalty_card_with_a_new_address_that_works_once(): void
    {
        [$first, $second] = [$this->chip(1), $this->chip(2)];
        $this->assertNotSame($first, $second);

        $to = $this->open($first)->assertStatus(302)->headers->get('Location');
        $this->assertStringContainsString('/loyalty/tap/', $to);
        $this->open($first)->assertForbidden()->assertSee(__('loyalty.public.ntag_used'));
        $this->open($second)->assertStatus(302);
        $this->open($first)->assertForbidden();
        $this->open($second)->assertForbidden();
        $this->assertSame(2, $this->tokens());

        // A tap never opened (3) dies as soon as a newer one (4) is used.
        $old = $this->chip(3);
        $this->open($this->chip(4))->assertStatus(302);
        $this->open($old)->assertForbidden();
        // The same chip counter from another card is that card's own tap.
        $this->open($this->chip(1, '04AABBCCDDEE80'))->assertStatus(302);
        $this->assertSame(2, $this->platform(fn () => Ntag424Chip::count()));
    }

    /** Owner decision 2026-12-23: with NTAG 424 the point comes right after the PIN; everything else still waits for the cashier. */
    public function test_the_point_is_added_after_the_pin_without_the_cashier(): void
    {
        $this->withCookie(config('session.cookie'), str_repeat('a', 40));
        $this->get($this->open($this->chip(1))->headers->get('Location'))->assertRedirect(route('loyalty.show', $this->business->slug));
        $this->assertSame(0, $this->platform(fn () => LoyaltyVisit::count()), 'a tap alone gives nothing');
        $this->post(route('loyalty.register', $this->business->slug), ['name' => 'Rana', 'phone' => '+96170111222', 'pin' => '1234', 'pin_confirmation' => '1234'])->assertSessionHas('loyalty_status', 'collected');
        $visit = $this->platform(fn () => LoyaltyVisit::sole());
        $this->assertSame([1, null], [$visit->visit_no, $visit->confirmed_by]);
        $this->assertSame('confirmed', $this->platform(fn () => LoyaltyClaim::sole()->status));
        $this->assertSame(1, AuditLog::where('action', 'loyalty.point_by_signed_tap')->count());

        // Same day again: no second point. A wrong PIN gives nothing either.
        $pay = fn (string $pin) => $this->post(route('loyalty.check-in', $this->business->slug), ['phone' => '+96170111222', 'pin' => $pin]);
        $this->get($this->open($this->chip(2))->headers->get('Location'));
        $pay('9999')->assertSessionHasErrors('pin');
        $pay('1234')->assertSessionHas('loyalty_status', 'already');
        $this->assertSame(1, $this->platform(fn () => LoyaltyVisit::count()));

        // Seven days of taps open exactly one prize game.
        foreach (range(2, 7) as $day) {
            $this->travel(1)->days();
            $this->get($this->open($this->chip($day + 10))->headers->get('Location'));
            $pay('1234')->assertSessionHas('loyalty_status', 'collected');
        }
        $this->assertSame([7, 1], $this->platform(fn () => [LoyaltyVisit::count(), \App\Models\LoyaltyReward::count()]));

        // The cashier's customer check says where the point came from.
        $owner = User::factory()->owner($this->business)->create();
        $this->actingAs($owner)->get(route('dashboard.loyalty.redeem', ['phone' => '+96170111222']))->assertOk()->assertSee(__('loyalty.owner.by_ntag424'));
    }

    /** Owner 2026-12-23: the PIN is needed once per phone; the next NTAG 424 taps on that phone give the point by themselves. */
    public function test_a_phone_that_entered_the_pin_once_gets_the_next_points_by_tapping_only(): void
    {
        $slug = $this->business->slug;
        $this->withCookie(config('session.cookie'), str_repeat('a', 40));
        $this->get($this->open($this->chip(1))->headers->get('Location'));
        $this->get(route('loyalty.show', [$slug, 'register' => 1]))->assertSee(__('loyalty.public.pin_hint_once'))->assertDontSee(__('loyalty.public.pin_hint'));
        $card = $this->post(route('loyalty.register', $slug), ['name' => 'Rana', 'phone' => '+96170111222', 'pin' => '1234', 'pin_confirmation' => '1234'])
            ->getCookie('astrea_card_'.$this->business->id);
        $this->assertNotNull($card);
        $points = fn () => $this->platform(fn () => LoyaltyVisit::count());
        $tap = fn (int $n) => $this->get($this->open($this->chip($n))->headers->get('Location'));

        // Another phone (no memory of the customer) is still asked for the PIN.
        $this->travel(1)->days();
        $tap(2)->assertSessionMissing('loyalty_status');
        $this->get(route('loyalty.show', $slug))->assertSee(__('loyalty.public.pin_title'));
        $this->assertSame(1, $points());

        // The same phone: tap, point, nothing to type. Once a day.
        $this->withCookie('astrea_card_'.$this->business->id, $card->getValue());
        $tap(3)->assertSessionHas('loyalty_status', 'collected');
        $tap(4)->assertSessionHas('loyalty_status', 'already');
        $this->assertSame(2, $points());

        // An ordinary card never uses this memory: PIN and cashier as before.
        $this->travel(1)->days();
        $raw = app(\App\Services\Loyalty\LoyaltyService::class)->issueToken(request(), $this->business, null, null, 'nfc', 5, null);
        $this->get(route('loyalty.tap', $raw))->assertSessionMissing('loyalty_status');
        $this->assertSame(2, $points());

        // A PIN reset ends the memory at once.
        $this->platform(fn () => app(\App\Services\Loyalty\LoyaltyService::class)->resetPin(\App\Models\LoyaltyCustomer::sole(), $this->admin));
        $tap(6);
        $this->assertSame(2, $points());
    }

    public function test_an_ordinary_card_still_waits_for_the_cashier(): void
    {
        $qr = app(\App\Services\Loyalty\LoyaltyService::class)->issueToken(request(), $this->business, null, null, 'nfc', 5, null);
        $this->withCookie(config('session.cookie'), str_repeat('a', 40));
        $this->get(route('loyalty.tap', $qr));
        $this->post(route('loyalty.register', $this->business->slug), ['name' => 'Rana', 'phone' => '+96170111222', 'pin' => '1234', 'pin_confirmation' => '1234'])->assertSessionHas('loyalty_status', 'pending');
        $this->assertSame([1, 0], $this->platform(fn () => [LoyaltyClaim::where('status', 'pending')->count(), LoyaltyVisit::count()]));
    }

    public function test_invented_changed_or_foreign_addresses_open_nothing(): void
    {
        $good = $this->chip(9);
        $flip = substr($good, 0, -1).(str_ends_with($good, '0') ? '1' : '0');
        $other = app(Ntag424Verifier::class)->ensureLink($this->premium());
        $foreign = str_replace($other->code, $this->link->code, $this->chip(9, link: $other));

        foreach ([$this->link->url(), $this->link->template(), $flip, $foreign, $this->link->url().'?d[]=1&m[]=2'] as $url) {
            $this->open($url)->assertForbidden()->assertSee(__('loyalty.public.ntag_invalid'));
        }
        $this->open(route('track.ntag424', 'aaaaaaaaaa'))->assertNotFound();
        $this->assertSame(0, $this->tokens());
        $this->open($good)->assertStatus(302); // the failed tries used nothing up
    }

    public function test_link_previews_do_not_use_up_the_tap(): void
    {
        $url = $this->chip(1);
        $this->withHeaders(['User-Agent' => 'WhatsApp/2.23'])->get($url)->assertNoContent();
        $this->withHeaders(self::UA)->head($url);
        $this->open($url)->assertStatus(302);
    }

    public function test_every_website_has_its_own_link_and_only_the_super_admin_sees_the_keys(): void
    {
        $other = app(Ntag424Verifier::class)->ensureLink($this->premium());
        $this->assertNotSame($this->link->code, $other->code);
        $this->assertNotSame($this->link->keys, $other->keys);
        $this->assertSame($this->link->id, app(Ntag424Verifier::class)->ensureLink($this->business)->id);
        $this->assertStringNotContainsString($this->link->keys['file'], DB::table('ntag424_links')->where('id', $this->link->id)->value('keys'));

        $owner = User::factory()->owner($this->business)->create();
        $page = $this->actingAs($owner)->get(route('dashboard.website.edit'))->assertOk()->assertSee($this->link->url())->assertDontSee($other->url());
        $page->assertDontSee($this->link->keys['file'])->assertDontSee(__('website.ntag424.program'));
        $this->post(route('admin.websites.ntag424', $this->business))->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.websites.edit', $this->business))->assertOk()->assertSee(__('website.ntag424.program'))->assertDontSee($this->link->keys['file']);
        $this->post(route('admin.websites.ntag424', $this->business))->assertOk()->assertSee($this->link->keys['file'])->assertSee($this->link->template());
        $this->assertSame(1, AuditLog::where('action', 'loyalty.ntag424_keys_viewed')->count());
    }

    public function test_positions_point_at_the_zeros_the_chip_replaces(): void
    {
        $t = 'https://example.com/n/abc?d='.str_repeat('0', 32).'&m='.str_repeat('0', 16);
        $file = str_repeat('#', 7).substr($t, 8); // length (2) + record header (4) + "https://" code (1)
        $at = Ntag424Verifier::offsets($t);
        $this->assertSame('?d=', substr($file, $at['data'] - 3, 3));
        $this->assertSame('&m=', substr($file, $at['mac'] - 3, 3));
    }

    public function test_locked_loyalty_shows_a_notice(): void
    {
        $plain = Business::factory()->create();
        $link = app(Ntag424Verifier::class)->ensureLink($plain);
        $this->open($this->chip(1, link: $link))->assertOk()->assertSee(__('nfc.public.loyalty_not_ready'));
        $this->assertSame(0, $this->tokens());
    }
}
