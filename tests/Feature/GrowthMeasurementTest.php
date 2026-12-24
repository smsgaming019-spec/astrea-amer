<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\Event;
use App\Models\Offer;
use App\Models\OfferImpression;
use App\Models\PageVisit;
use App\Models\User;
use App\Services\PageService;
use App\Services\SubscriptionService;
use App\Services\System\RetentionService;
use App\Services\Tracking\AnalyticsService;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Master brief, Growth: daily / monthly schedules, offers shown and opened, campaign results, comparisons, feedback dates. */
class GrowthMeasurementTest extends TestCase
{
    use RefreshDatabase;

    private const UA = ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)'];

    private Business $business;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2027-01-06 13:00:00', 'UTC')); // Wednesday 15:00 in Beirut
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        [$this->business, $this->owner] = $this->site();
    }

    private function site(): array
    {
        $b = Business::factory()->create(['timezone' => 'Asia/Beirut', 'currency' => 'USD', 'default_locale' => 'en']);
        $owner = User::factory()->owner($b)->create();
        $pages = app(PageService::class);
        $this->platform(fn () => $pages->publish($pages->ensure($b, $this->admin), $this->admin));
        app(SubscriptionService::class)->create($b, $this->platform(fn () => Bundle::where('key', 'growth')->first()), ['period' => 'monthly', 'amount' => 15, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonths(6), 'grace_days' => 3], $this->admin);

        return [$b, $owner];
    }

    private function in(callable $cb, ?Business $b = null): mixed
    {
        return app(TenantContext::class)->forBusiness(($b ?? $this->business)->id, $cb);
    }

    private function offer(array $over = [], ?User $as = null, ?Business $b = null): Offer
    {
        $this->actingAs($as ?? $this->owner)->post(route('dashboard.marketing.offers.store'), $over + ['name_en' => 'Deal', 'old_price' => 10, 'new_price' => 8, 'link_url' => 'https://example.com/m', 'is_active' => 1])->assertSessionHasNoErrors();
        auth()->logout();

        return $this->in(fn () => Offer::latest('id')->first(), $b);
    }

    private function event(array $over): Event
    {
        $this->actingAs($this->owner)->post(route('dashboard.marketing.events.store'), $over + ['name_en' => 'Happy Hour', 'type' => 'happy_hour', 'starts_at' => '2027-01-01T00:00', 'ends_at' => '2027-06-01T00:00', 'daily_start' => '17:00', 'daily_end' => '19:00', 'is_active' => 1])->assertSessionHasNoErrors();

        return $this->in(fn () => Event::latest('id')->first());
    }

    public function test_daily_and_monthly_schedules_follow_the_business_clock(): void
    {
        $live = fn (Event $e, string $local) => $e->windowAt('Asia/Beirut', Carbon::parse($local, 'Asia/Beirut')) !== null;

        $daily = $this->event(['repeat_mode' => 'daily']);
        $this->assertSame('daily', $daily->repeatMode());
        $this->assertTrue($live($daily, '2027-01-10 18:00'));
        $this->assertFalse($live($daily, '2027-01-10 19:00'));

        $monthly = $this->event(['repeat_mode' => 'monthly', 'repeat_month_days' => [1, 15]]);
        $this->assertSame('monthly', $monthly->repeatMode());
        $this->assertTrue($live($monthly, '2027-01-15 18:00'));
        $this->assertFalse($live($monthly, '2027-01-16 18:00'));
        $this->assertSame('2027-01-15 17:00', $monthly->nextStart('Asia/Beirut')->setTimezone('Asia/Beirut')->format('Y-m-d H:i'));

        $once = $this->event(['repeat_mode' => 'none']);
        $this->assertFalse($once->repeats());
        $this->actingAs($this->owner)->post(route('dashboard.marketing.events.store'), ['name_en' => 'X', 'type' => 'happy_hour', 'starts_at' => '2027-01-01T00:00', 'ends_at' => '2027-06-01T00:00', 'repeat_mode' => 'monthly', 'daily_start' => '17:00', 'daily_end' => '19:00'])->assertSessionHasErrors('repeat_month_days');
    }

    public function test_offers_shown_and_opened_are_counted_and_give_a_rate(): void
    {
        $offer = $this->offer();
        for ($i = 0; $i < 4; $i++) {
            $this->withHeaders(self::UA)->post(route('track.offers-shown'), ['ids' => $offer->id.','.$offer->id])->assertNoContent();
        }
        $this->withHeaders(self::UA)->get(route('track.offer', $offer->id))->assertRedirect('https://example.com/m');
        $row = app(AnalyticsService::class)->summary($this->business, '2027-01-06', '2027-01-06')['offers'][0];
        $this->assertSame([4, 1, 25.0], [$row['shown'], $row['opened'], $row['rate']]);

        $this->actingAs($this->owner)->get(route('dashboard.analytics'))->assertOk()->assertSee('25%');
        $this->get(route('page.show', $this->business->slug))->assertSee('data-shown-url', false)->assertSee('-20%');
    }

    public function test_robots_unknown_paused_and_mixed_business_offers_are_not_counted(): void
    {
        $offer = $this->offer();
        $paused = $this->offer(['is_active' => 0]);
        [$other, $otherOwner] = $this->site();
        $foreign = $this->offer([], $otherOwner, $other);

        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->post(route('track.offers-shown'), ['ids' => $offer->id])->assertNoContent();
        $this->withHeaders(self::UA)->post(route('track.offers-shown'), ['ids' => $paused->id.',999999,abc'])->assertNoContent();
        $this->withHeaders(self::UA)->post(route('track.offers-shown'), ['ids' => $offer->id.','.$foreign->id])->assertNoContent();
        $this->withHeaders(self::UA)->post(route('track.offers-shown'))->assertNoContent();
        $this->assertSame(0, $this->platform(fn () => OfferImpression::count()));
    }

    public function test_campaign_page_shows_its_own_results_and_history(): void
    {
        $offer = $this->offer();
        $this->actingAs($this->owner)->post(route('dashboard.marketing.campaigns.store'), ['name' => 'Ramadan nights', 'kind' => 'ramadan', 'starts_at' => '2027-01-06T10:00', 'ends_at' => '2027-01-20T10:00', 'offers' => [$offer->id]])->assertSessionHasNoErrors();
        $c = $this->in(fn () => Campaign::first());
        $this->assertSame('ramadan', $c->kind);
        $this->post(route('dashboard.marketing.campaigns.action', [$c, 'activate']));
        auth()->logout();
        $this->withHeaders(self::UA)->get(route('page.show', $this->business->slug))->assertOk();
        $this->withHeaders(self::UA)->post(route('track.offers-shown'), ['ids' => $offer->id]);

        $r = app(AnalyticsService::class)->campaign($this->business, $this->in(fn () => $c->fresh()->load('items')));
        $this->assertSame([1, 1, 0], [$r['visits'], $r['shown'], $r['opened']]);
        $this->actingAs($this->owner)->get(route('dashboard.marketing.campaigns.edit', $c))->assertOk()->assertSee('Activated')->assertSee('Created')->assertSee($this->owner->name);
    }

    public function test_period_is_compared_with_the_days_just_before(): void
    {
        $visit = fn (string $day) => $this->in(fn () => (new PageVisit)->forceFill(['business_id' => $this->business->id, 'source' => 'nfc', 'visited_at' => $day.' 10:00:00', 'local_date' => $day, 'ip_hash' => str_repeat('a', 64), 'device_hash' => str_repeat('b', 64)])->save());
        foreach (['2027-01-06', '2027-01-05', '2027-01-04', '2026-12-30'] as $d) {
            $visit($d);
        }
        $a = app(AnalyticsService::class)->summary($this->business, '2026-12-31', '2027-01-06');
        $this->assertSame(3, $a['total']);
        $this->assertSame(['2026-12-24', '2026-12-30', 1], [$a['previous']['from'], $a['previous']['to'], $a['previous']['total']]);
        $this->actingAs($this->owner)->get(route('dashboard.analytics', ['from' => '2026-12-31', 'to' => '2027-01-06']))->assertSee('Up 200%');
    }

    public function test_feedback_date_filter_accepts_dates_and_ignores_rubbish(): void
    {
        $this->actingAs($this->owner)->get(route('dashboard.engagement.survey', ['from' => '2027-01-01', 'to' => '2027-01-06']))->assertOk()->assertSee('value="2027-01-01"', false);
        $this->actingAs($this->owner)->get(route('dashboard.engagement.survey', ['from' => 'x', 'to' => '2027-99-99']))->assertOk();
    }

    public function test_old_offer_counters_are_deleted_with_the_visits(): void
    {
        config(['astrea.retention_months' => 12]); // off by default: everything is kept
        $offer = $this->offer();
        $this->withHeaders(self::UA)->post(route('track.offers-shown'), ['ids' => $offer->id]);
        $this->travel(13)->months();
        $this->assertSame(1, app(RetentionService::class)->prune()['offer_impressions']);
    }
}
