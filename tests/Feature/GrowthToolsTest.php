<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Business;
use App\Models\Event;
use App\Models\LinkClick;
use App\Models\Offer;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\User;
use App\Services\PageService;
use App\Services\SubscriptionService;
use App\Services\System\RetentionService;
use App\Support\Tenancy\TenantContext;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Unified brief part 3 (Growth): weekly Happy Hour, offer states / link / order, customer polls, votes in analytics. */
class GrowthToolsTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    private User $admin;

    private const UA = ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        // Wednesday 2027-01-06 15:00 in Beirut (13:00 UTC).
        $this->travelTo(Carbon::parse('2027-01-06 13:00:00', 'UTC'));
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut', 'currency' => 'USD', 'default_locale' => 'en']);
        $this->owner = User::factory()->owner($this->business)->create();
        $pages = app(PageService::class);
        $this->platform(fn () => $pages->publish($pages->ensure($this->business, $this->admin), $this->admin));
        $this->plan('growth');
    }

    private function plan(string $key, ?Business $b = null): void
    {
        $bundle = $this->platform(fn () => Bundle::where('key', $key)->first());
        app(SubscriptionService::class)->create($b ?? $this->business, $bundle, ['period' => 'monthly', 'amount' => 15, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonths(2), 'grace_days' => 3], $this->admin);
    }

    private function in(callable $fn): mixed
    {
        return app(TenantContext::class)->forBusiness($this->business->id, $fn);
    }

    private function happyHour(array $over = []): Event
    {
        $this->actingAs($this->owner)->post(route('dashboard.marketing.events.store'), $over + [
            'name_en' => 'Happy Hour', 'type' => 'happy_hour', 'banner_en' => 'Two for one',
            'starts_at' => '2027-01-01T00:00', 'ends_at' => '2027-03-01T00:00', 'is_active' => 1,
            'repeat' => 1, 'repeat_days' => [3, 5], 'daily_start' => '14:00', 'daily_end' => '16:00',
        ])->assertSessionHasNoErrors()->assertRedirect(route('dashboard.marketing.events'));
        auth()->logout();

        return $this->in(fn () => Event::latest('id')->first());
    }

    private function poll(array $over = []): Poll
    {
        $this->actingAs($this->owner)->post(route('dashboard.marketing.polls.store'), $over + [
            'question_en' => 'Which dessert next?', 'options' => [['en' => 'Cheesecake'], ['en' => 'Tiramisu'], ['en' => ''], ['en' => 'Brownie']],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        return $this->in(fn () => Poll::latest('id')->first());
    }

    public function test_weekly_happy_hour_is_live_only_on_its_days_and_hours_with_a_countdown_to_todays_end(): void
    {
        $event = $this->happyHour();
        $this->assertSame('3,5', $event->repeat_days);

        // Wednesday 15:00 Beirut: live, counting down to 16:00 Beirut (14:00 UTC).
        $this->get('/'.$this->business->slug)->assertOk()->assertSee('Two for one')
            ->assertSee('data-ends="2027-01-06T14:00:00+00:00"', false);

        // Wednesday 16:30: over for today.
        $this->travelTo(Carbon::parse('2027-01-06 14:30:00', 'UTC'));
        $this->get('/'.$this->business->slug)->assertDontSee('Two for one');
        $this->assertSame('2027-01-08 14:00', $event->fresh()->nextStart('Asia/Beirut')->setTimezone('Asia/Beirut')->format('Y-m-d H:i'), 'next: Friday 14:00');

        // Thursday 15:00: not one of its days.
        $this->travelTo(Carbon::parse('2027-01-07 13:00:00', 'UTC'));
        $this->get('/'.$this->business->slug)->assertDontSee('Two for one');

        // The list says scheduled with the next start.
        $this->actingAs($this->owner)->get(route('dashboard.marketing.events'))->assertOk()->assertSee(__('marketing.state.scheduled'))->assertSee('Wed, Fri');
    }

    public function test_window_crossing_midnight_belongs_to_the_day_it_starts(): void
    {
        $this->happyHour(['repeat_days' => [3], 'daily_start' => '22:00', 'daily_end' => '01:00']);
        // Thursday 00:30 Beirut = Wednesday's window.
        $this->travelTo(Carbon::parse('2027-01-06 22:30:00', 'UTC'));
        $this->get('/'.$this->business->slug)->assertSee('Two for one');
    }

    public function test_weekly_repeat_needs_days_and_times(): void
    {
        $this->actingAs($this->owner)->post(route('dashboard.marketing.events.store'), [
            'name_en' => 'HH', 'type' => 'happy_hour', 'starts_at' => '2027-01-01T00:00', 'ends_at' => '2027-03-01T00:00', 'is_active' => 1, 'repeat' => 1,
        ])->assertSessionHasErrors(['repeat_days', 'daily_start', 'daily_end']);
    }

    public function test_offer_states_publish_pause_resume_reorder_and_tracked_menu_link(): void
    {
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.store'), ['name_en' => 'Latte', 'new_price' => '3', 'link_url' => 'https://menu.example.com/#latte'])->assertRedirect();
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.store'), ['name_en' => 'Mocha', 'new_price' => '4', 'is_active' => 1])->assertRedirect();
        [$latte, $mocha] = $this->in(fn () => [Offer::where('name_en', 'Latte')->first(), Offer::where('name_en', 'Mocha')->first()]);

        $this->assertSame('draft', $latte->state());
        $this->assertSame('live', $mocha->state());
        $this->get('/'.$this->business->slug)->assertDontSee('Latte')->assertSee('Mocha');

        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.action', [$latte, 'publish']))->assertRedirect();
        $this->assertSame('live', $latte->fresh()->state());
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.action', [$mocha, 'pause']))->assertRedirect();
        $this->assertSame('paused', $mocha->fresh()->state());
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.action', [$mocha, 'resume']))->assertRedirect();

        // Order: Latte first (created first); move Mocha up.
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.move', [$mocha, 'up']))->assertRedirect();
        $this->assertSame(['Mocha', 'Latte'], $this->in(fn () => Offer::orderBy('sort')->pluck('name_en')->all()));
        $html = $this->get('/'.$this->business->slug)->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'Latte'), strpos($html, 'Mocha'));

        // "See on the menu" goes through a counted redirect.
        $this->assertStringContainsString(route('track.offer', $latte->id), $html);
        $this->withHeaders(self::UA)->get(route('track.offer', $latte->id))->assertRedirect('https://menu.example.com/#latte');
        $this->assertSame(1, $this->in(fn () => LinkClick::where('link_type', 'offer')->count()));
        $this->actingAs($this->owner)->get(route('dashboard.marketing.offers'))->assertSee(__('marketing.offer_pause'));
        $this->actingAs($this->owner)->get(route('dashboard.marketing.offers.edit', $latte))->assertSee(__('marketing.offer_preview'));

        // A paused offer's link is closed.
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.action', [$latte, 'pause']));
        $this->get(route('track.offer', $latte->id))->assertNotFound();
    }

    public function test_poll_lifecycle_one_vote_per_phone_private_results_and_one_open_poll(): void
    {
        $poll = $this->poll();
        $this->assertCount(3, $poll->options, 'empty rows ignored');
        $this->get(route('engagement.poll', $this->business->slug))->assertOk()->assertSee(__('polls.public.none'));

        $this->actingAs($this->owner)->post(route('dashboard.marketing.polls.action', [$poll, 'open']))->assertRedirect();
        auth()->logout();
        $this->get(route('engagement.poll', $this->business->slug))->assertOk()->assertSee('Which dessert next?')->assertSee('Tiramisu');

        $phone = str_repeat('a', 40);
        $this->withHeaders(self::UA)->withCookie('astrea_dev', $phone)->post(route('engagement.poll.vote', $this->business->slug), ['poll' => $poll->id, 'option' => 1])->assertRedirect()->assertSessionHas('poll_done', 'voted');
        // Same phone again: not counted.
        $this->withCookie('astrea_dev', $phone)->post(route('engagement.poll.vote', $this->business->slug), ['poll' => $poll->id, 'option' => 0])->assertSessionHas('poll_done', 'already');
        $this->assertSame(1, $this->in(fn () => PollVote::count()));

        // Bad option refused; customers never see totals.
        $this->post(route('engagement.poll.vote', $this->business->slug), ['poll' => $poll->id, 'option' => 9])->assertSessionHasErrors('option');
        $this->get(route('engagement.poll', $this->business->slug))->assertDontSee('100%');

        // Owner sees results; options count locked after votes.
        $this->actingAs($this->owner)->get(route('dashboard.marketing.polls.edit', $poll))->assertOk()->assertSee('100%');
        $this->actingAs($this->owner)->put(route('dashboard.marketing.polls.update', $poll), ['question_en' => 'Q', 'options' => [['en' => 'A'], ['en' => 'B']]])->assertSessionHasErrors('options');

        // Opening another poll closes this one.
        $second = $this->poll(['question_en' => 'Best offer time?', 'options' => [['en' => 'Morning'], ['en' => 'Evening']]]);
        $this->actingAs($this->owner)->post(route('dashboard.marketing.polls.action', [$second, 'open']));
        $this->assertSame('closed', $poll->fresh()->state());
        $this->assertSame('open', $second->fresh()->state());
        auth()->logout();
        // An old form for the closed poll is refused.
        $this->post(route('engagement.poll.vote', $this->business->slug), ['poll' => $poll->id, 'option' => 0])->assertNotFound();
    }

    public function test_poll_block_on_website_preview_never_votes_and_analytics_counts_real_votes(): void
    {
        $poll = $this->poll();
        $this->actingAs($this->owner)->post(route('dashboard.marketing.polls.action', [$poll, 'open']));
        $this->actingAs($this->owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['poll' => ['on' => 1, 'position' => 'bottom']]])->assertOk();

        // Preview: the block links nowhere (no real request).
        $preview = $this->actingAs($this->owner)->get(route('dashboard.website.preview'))->assertOk()->getContent();
        $this->assertStringContainsString('astrea-w--poll', $preview);
        $this->assertStringNotContainsString(route('engagement.poll', $this->business->slug), $preview);
        $this->actingAs($this->owner)->post(route('dashboard.website.publish'));
        auth()->logout();
        $this->get('/'.$this->business->slug)->assertSee(route('engagement.poll', $this->business->slug), false);

        $this->withHeaders(self::UA)->post(route('engagement.poll.vote', $this->business->slug), ['poll' => $poll->id, 'option' => 2]);
        $this->actingAs($this->owner)->get(route('dashboard.analytics'))->assertOk()->assertSee(__('polls.analytics_title'))->assertSee('Brownie');
    }

    public function test_polls_need_growth_and_stay_inside_the_business(): void
    {
        $other = Business::factory()->create(['timezone' => 'UTC']);
        $this->plan('essential', $other);
        $otherOwner = User::factory()->owner($other)->create();
        $this->actingAs($otherOwner)->get(route('dashboard.marketing.polls'))->assertForbidden();
        $this->get(route('engagement.poll', $other->slug))->assertNotFound();

        $poll = $this->poll();
        $this->plan('growth', $other);
        $this->actingAs($otherOwner)->get(route('dashboard.marketing.polls.edit', $poll))->assertNotFound();
        $this->actingAs($otherOwner)->post(route('dashboard.marketing.polls.action', [$poll, 'open']))->assertNotFound();
    }

    public function test_demo_traffic_is_never_counted_and_votes_follow_retention(): void
    {
        $this->business->forceFill(['is_demo' => true])->save();
        $this->withHeaders(self::UA)->get('/'.$this->business->slug.'?src=nfc');
        $this->withHeaders(self::UA)->get('/'.$this->business->slug);
        $this->assertSame(0, $this->in(fn () => \App\Models\PageVisit::count()));
        $this->business->forceFill(['is_demo' => false])->save();

        $poll = $this->poll();
        $this->actingAs($this->owner)->post(route('dashboard.marketing.polls.action', [$poll, 'open']));
        auth()->logout();
        $this->withHeaders(self::UA)->post(route('engagement.poll.vote', $this->business->slug), ['poll' => $poll->id, 'option' => 0]);
        $this->travelTo(now()->addMonths(13));
        config(['astrea.retention_months' => 12]); // off by default: everything is kept
        app(RetentionService::class)->prune();
        $this->assertSame(0, $this->in(fn () => PollVote::count()));
    }
}
