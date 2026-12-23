<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\LoyaltyCustomer;
use App\Models\PushDelivery;
use App\Models\PushMessage;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Loyalty\LoyaltyService;
use App\Services\Push\PushService;
use App\Services\Push\WebPush;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Owner request 2026-12-23: the business owner writes, designs and times notifications to consenting loyalty customers. */
class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private Business $shop;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $k = WebPush::newKeys();
        config(['astrea.push.public_key' => WebPush::encode($k['public']), 'astrea.push.private_key' => WebPush::encode($k['private'])]);
        $this->travelTo('2026-12-23 08:00:00'); // 10:00 in Beirut
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->shop = $this->premium();
        $this->owner = User::factory()->owner($this->shop)->create();
    }

    private function premium(): Business
    {
        $b = Business::factory()->create(['timezone' => 'Asia/Beirut', 'default_locale' => 'en']);
        app(SubscriptionService::class)->create($b, $this->platform(fn () => Bundle::where('key', 'premium')->first()), ['period' => 'monthly', 'amount' => 25, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $this->admin);

        return $b;
    }

    private function customer(Business $b, string $phone): LoyaltyCustomer
    {
        $s = app(LoyaltyService::class);

        return $s->register($b, 'Rana', $phone, '1234', $s->device($b, str_repeat('d', 40)));
    }

    private function phone(string $id = 'a'): array
    {
        return ['endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$id, 'keys' => ['p256dh' => WebPush::encode(WebPush::newKeys()['public']), 'auth' => WebPush::encode(random_bytes(16))]];
    }

    private function subscribed(Business $b, string $phone, string $id): LoyaltyCustomer
    {
        $c = $this->customer($b, $phone);
        $p = $this->phone($id);
        app(PushService::class)->subscribe($b, $c, $p['endpoint'], $p['keys']['p256dh'], $p['keys']['auth']);

        return $c;
    }

    private function form(array $change = []): array
    {
        return $change + ['title' => 'Fresh at 3', 'body' => 'Cinnamon rolls', 'font' => 'classic', 'background' => '#141213', 'text' => '#dcb676', 'picture' => 'none', 'audience' => 'all', 'when' => 'later', 'date' => '2026-12-23', 'time' => '14:00'];
    }

    private function url(): string
    {
        return route('dashboard.loyalty.push.store');
    }

    public function test_a_customer_says_yes_and_can_stop(): void
    {
        $on = route('loyalty.push.on', $this->shop->slug);
        $p = $this->phone();
        $this->postJson($on, $p)->assertForbidden(); // not signed in to a card

        $c = $this->customer($this->shop, '+96170111222');
        $this->post(route('loyalty.sign-in', $this->shop->slug), ['phone' => '+96170111222', 'pin' => '1234']);
        $this->get(route('loyalty.show', $this->shop->slug))->assertSee('data-push', false)->assertSee(__('push.customer.no'));
        $this->postJson($on, ['endpoint' => 'https://evil.test/x'] + $p)->assertUnprocessable();
        $this->postJson($on, ['endpoint' => 'https://127.0.0.1/x'] + $p)->assertUnprocessable();
        $this->postJson($on, ['keys' => ['p256dh' => 'AAAA', 'auth' => 'AAAA']] + $p)->assertUnprocessable();
        $this->postJson($on, $p)->assertOk();
        $this->postJson($on, $p)->assertOk();
        $sub = $this->platform(fn () => PushSubscription::sole());
        $this->assertSame([$this->shop->id, $c->id], [$sub->business_id, $sub->loyalty_customer_id]);

        $this->deleteJson($on, ['endpoint' => $p['endpoint']])->assertOk();
        $this->assertSame(0, $this->platform(fn () => PushSubscription::count()));
    }

    public function test_it_goes_out_at_the_chosen_time_and_only_once(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $this->subscribed($this->shop, '+96170111222', 'one');
        $other = $this->premium();
        $this->subscribed($other, '+96170111333', 'other');

        $this->actingAs($this->owner)->get(route('dashboard.loyalty.push.index'))->assertOk()->assertSee('data-count="1"', false);
        $this->post($this->url(), $this->form())->assertSessionHasNoErrors()->assertRedirect();
        $m = $this->platform(fn () => PushMessage::sole());
        $this->assertSame('2026-12-23 12:00:00', $m->send_at->utc()->format('Y-m-d H:i:s'), '2 pm in Beirut');

        $this->travelTo('2026-12-23 11:59:30');
        $this->artisan('astrea:push:send')->assertSuccessful();
        Http::assertNothingSent();

        $this->travelTo('2026-12-23 12:00:05');
        $this->artisan('astrea:push:send');
        $this->artisan('astrea:push:send');
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->url() === 'https://fcm.googleapis.com/fcm/send/one' && $r->hasHeader('Content-Encoding', 'aes128gcm') && str_starts_with($r->header('Authorization')[0], 'vapid t=')
            && ! str_contains($r->body(), 'Cinnamon'));
        $this->assertSame('sent', $m->refresh()->status);
        $this->assertSame(1, AuditLog::where('action', 'push.sent')->count());

        // The customer presses it: the offer opens in the owner's font and colours and counts as opened.
        $token = $this->platform(fn () => PushDelivery::sole()->token);
        $this->get(route('loyalty.message', [$this->shop->slug, $token]))->assertOk()->assertSee('Cinnamon rolls')->assertSee('#dcb676')->assertSee('Amiri')->assertDontSee('+961');
        $this->get(route('loyalty.message', [$other->slug, $token]))->assertNotFound();
        $this->actingAs($this->owner)->get(route('dashboard.loyalty.push.index'))->assertSee('Fresh at 3')->assertSee(__('push.owner.state.sent'));
        $this->assertNotNull($this->platform(fn () => PushDelivery::sole()->opened_at));
    }

    public function test_send_now_leaves_at_once_and_a_dead_phone_is_forgotten(): void
    {
        Http::fake(['*/gone' => Http::response('', 410), '*/down' => Http::response('', 500), '*' => Http::response('', 201)]);
        foreach (['ok', 'gone', 'down'] as $i => $id) {
            $this->subscribed($this->shop, '+9617000000'.$i, $id);
        }
        $this->actingAs($this->owner)->post($this->url(), $this->form(['when' => 'now']))->assertSessionHasNoErrors();
        $this->assertSame('sent', $this->platform(fn () => PushMessage::sole()->status));
        $this->assertSame(['failed' => 1, 'gone' => 1, 'sent' => 1], $this->platform(fn () => PushDelivery::pluck('status')->countBy()->sortKeys()->all()));
        $this->assertSame(2, $this->platform(fn () => PushSubscription::count()));
    }

    public function test_audiences_and_blocked_customers(): void
    {
        $push = app(PushService::class);
        $visits = ['+96170000001' => 1, '+96170000002' => 3, '+96170000003' => 6];
        foreach ($visits as $phone => $n) {
            $c = $this->subscribed($this->shop, $phone, 'p'.$n);
            $this->platform(function () use ($c, $n) {
                for ($i = 1; $i <= $n; $i++) {
                    (new \App\Models\LoyaltyVisit)->forceFill(['business_id' => $c->business_id, 'loyalty_customer_id' => $c->id, 'cycle_no' => 1, 'visit_no' => $i, 'visited_at' => now()->subDays(10 - $i), 'local_date' => now()->subDays(10 - $i)->toDateString()])->save();
                }
            });
        }
        $count = fn ($a) => app(\App\Support\Tenancy\TenantContext::class)->forBusiness($this->shop->id, fn () => $push->targets($a)->count());
        $this->assertSame([3, 2, 1], [$count('all'), $count('regular'), $count('near')]);
        $this->platform(fn () => LoyaltyCustomer::where('phone', '+96170000003')->update(['status' => 'blocked']));
        $this->assertSame([2, 1, 0], [$count('all'), $count('regular'), $count('near')]);
    }

    public function test_cancel_late_and_locked_messages_are_never_sent(): void
    {
        Http::fake();
        $this->subscribed($this->shop, '+96170111222', 'one');
        $this->actingAs($this->owner);
        $this->post($this->url(), $this->form(['time' => '11:00']));
        $m = $this->platform(fn () => PushMessage::sole());
        $this->post(route('dashboard.loyalty.push.cancel', $m))->assertRedirect();
        $this->post($this->url(), $this->form(['time' => '12:00', 'title' => 'Late']));
        $this->travelTo('2026-12-23 13:30:00'); // the server was off for 3.5 hours
        $this->artisan('astrea:push:send');
        $this->assertSame(['cancelled', 'missed'], $this->platform(fn () => PushMessage::orderBy('id')->pluck('status')->all()));
        $this->post(route('dashboard.loyalty.push.cancel', $m))->assertSessionHas('status', __('push.owner.too_late'));
        Http::assertNothingSent();
    }

    public function test_limits_and_wrong_input(): void
    {
        $this->actingAs($this->owner);
        foreach ([['title' => ''], ['title' => str_repeat('a', 61)], ['body' => str_repeat('a', 201)], ['font' => 'x'], ['audience' => 'x'], ['picture' => 'photo'], ['time' => '25:00'], ['date' => '2026-12-22'], ['date' => '2027-12-22'], ['text' => '#1a1510']] as $bad) {
            $this->post($this->url(), $this->form($bad))->assertSessionHasErrors();
        }
        $this->post($this->url(), $this->form(['picture' => 'photo', 'image' => UploadedFile::fake()->create('a.svg', 3, 'image/svg+xml')]))->assertSessionHasErrors('image');
        $this->post($this->url(), $this->form(['picture' => 'design', 'image' => UploadedFile::fake()->image('a.png', 1024, 512)]))->assertSessionHasNoErrors();
        $this->post($this->url(), $this->form(['time' => '15:00']))->assertSessionHasNoErrors();
        $this->post($this->url(), $this->form(['time' => '16:00']))->assertSessionHasNoErrors();
        $this->post($this->url(), $this->form(['time' => '17:00']))->assertSessionHasErrors('date');
        $this->post($this->url(), $this->form(['date' => '2026-12-24']))->assertSessionHasNoErrors();
    }

    public function test_only_the_owner_of_a_business_with_the_loyalty_plan(): void
    {
        $m = $this->platform(fn () => app(PushService::class)->schedule($this->shop, ['title' => 'x', 'body' => 'y', 'look' => [], 'audience' => 'all'], now()->addHour(), null, $this->owner));
        $this->actingAs(User::factory()->staff($this->shop)->create())->get(route('dashboard.loyalty.push.index'))->assertForbidden();
        $this->post($this->url(), $this->form())->assertForbidden();

        $other = User::factory()->owner($this->premium())->create();
        $this->actingAs($other)->post(route('dashboard.loyalty.push.cancel', $m))->assertNotFound();
        $this->assertSame('scheduled', $this->platform(fn () => $m->refresh()->status));

        $plain = User::factory()->owner(Business::factory()->create())->create();
        $this->assertNotSame(200, $this->actingAs($plain)->get(route('dashboard.loyalty.push.index'))->status());
    }

    public function test_without_server_keys_nothing_is_offered(): void
    {
        config(['astrea.push.private_key' => null]);
        $this->customer($this->shop, '+96170111222');
        $this->actingAs($this->owner)->get(route('dashboard.loyalty.push.index'))->assertOk()->assertSee(__('push.owner.not_ready'))->assertDontSee('data-push-form', false);
        $this->post($this->url(), $this->form())->assertForbidden();
        auth()->logout();
        $this->post(route('loyalty.sign-in', $this->shop->slug), ['phone' => '+96170111222', 'pin' => '1234']);
        $this->get(route('loyalty.show', $this->shop->slug))->assertOk()->assertDontSee('data-push', false);
    }
}
