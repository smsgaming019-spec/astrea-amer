<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\BusinessFeature;
use App\Models\Draw;
use App\Models\DrawEntry;
use App\Models\EngagementSetting;
use App\Models\Feature;
use App\Models\LinkClick;
use App\Models\Permission;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Services\Engagement\EngagementService;
use App\Services\PageService;
use App\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Phase 6 — Bundle Three: Google review link, satisfaction survey, monthly draw. */
class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private const REVIEW = 'https://g.page/r/CAbc123/review';

    private User $admin;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(10, 0));
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut', 'default_locale' => 'en']);
        $this->owner = User::factory()->owner($this->business)->create();
        $pages = app(PageService::class);
        $this->platform(fn () => $pages->publish($pages->ensure($this->business, $this->admin), $this->admin));
        $this->unlock($this->business);
        $this->phone('a');
    }

    private function unlock(Business $b): void
    {
        $bundle = $this->platform(fn () => Bundle::where('key', 'engagement')->first());
        app(SubscriptionService::class)->create($b, $bundle, ['period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonths(2), 'grace_days' => 3], $this->admin);
    }

    private function lockFeature(string $key, ?Business $b = null): void
    {
        $this->platform(fn () => BusinessFeature::where('business_id', ($b ?? $this->business)->id)->where('feature_id', Feature::where('key', $key)->value('id'))->update(['status' => 'locked']));
    }

    private function phone(string $letter): void
    {
        $this->withCookie('astrea_dev', str_repeat($letter, 40));
    }

    private function in(callable $fn, ?Business $b = null): mixed
    {
        return app(TenantContext::class)->forBusiness(($b ?? $this->business)->id, $fn);
    }

    private function setReviewUrl(string $url = self::REVIEW): void
    {
        $this->actingAs($this->owner)->put(route('dashboard.engagement.reviews.update'), ['google_review_url' => $url, 'show_review_card' => 1])->assertSessionHasNoErrors();
        auth()->logout();
    }

    private function enter(string $name = 'Rami', string $phone = '+961 70 111 222'): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('engagement.draw.enter', $this->business->slug), ['name' => $name, 'phone' => $phone, 'consent' => 1]);
    }

    /* ───────────── Locks ───────────── */

    public function test_locked_bundle_hides_everything_on_the_server(): void
    {
        $other = Business::factory()->create(['default_locale' => 'en']);
        $ownerB = User::factory()->owner($other)->create();
        foreach (['reviews', 'survey', 'draw'] as $r) {
            $this->actingAs($ownerB)->get(route('dashboard.engagement.'.$r))->assertForbidden();
        }
        auth()->logout();
        $this->get(route('engagement.survey', $other->slug))->assertNotFound();
        $this->get(route('engagement.draw', $other->slug))->assertNotFound();
        $this->post(route('engagement.draw.enter', $other->slug), ['name' => 'A', 'phone' => '+96170000000', 'consent' => 1])->assertNotFound();
        $this->get(route('engagement.review', $other->slug))->assertNotFound();
        $this->assertSame(0, $this->platform(fn () => DrawEntry::count()));
    }

    public function test_one_locked_feature_locks_only_that_part(): void
    {
        $this->lockFeature('monthly_draw');
        $this->get(route('engagement.draw', $this->business->slug))->assertNotFound();
        $this->actingAs($this->owner)->get(route('dashboard.engagement.draw'))->assertForbidden();
        $this->actingAs($this->owner)->get(route('dashboard.engagement.survey'))->assertOk();
        auth()->logout();
        $this->get('/'.$this->business->slug)->assertOk()->assertDontSee(__('engagement.public.draw_card'))->assertSee(__('engagement.public.survey_card'));
    }

    /* ───────────── Google review link ───────────── */

    public function test_review_link_accepts_only_google_and_is_audited(): void
    {
        $this->actingAs($this->owner)->put(route('dashboard.engagement.reviews.update'), ['google_review_url' => 'https://evil.example/review'])->assertSessionHasErrors('google_review_url');
        $this->actingAs($this->owner)->put(route('dashboard.engagement.reviews.update'), ['google_review_url' => 'http://g.page/r/x/review'])->assertSessionHasErrors('google_review_url');
        $this->actingAs($this->owner)->put(route('dashboard.engagement.reviews.update'), ['google_review_url' => 'https://google.com.evil.io/x'])->assertSessionHasErrors('google_review_url');
        $this->setReviewUrl();
        $this->assertSame(self::REVIEW, $this->in(fn () => EngagementSetting::find($this->business->id)->google_review_url));
        $this->assertTrue(EngagementService::isGoogleReviewUrl('https://search.google.com/local/writereview?placeid=X'));
        $this->assertTrue(EngagementService::isGoogleReviewUrl('https://www.google.com.lb/maps/place/x'));
        $this->assertTrue($this->platform(fn () => AuditLog::where('action', 'engagement.settings_updated')->where('business_id', $this->business->id)->exists()));
    }

    public function test_review_card_redirects_to_google_and_counts_the_tap_honestly(): void
    {
        $this->get('/'.$this->business->slug)->assertDontSee(__('engagement.public.review_title')); // no link yet
        $this->setReviewUrl();
        $this->get('/'.$this->business->slug)->assertSee(__('engagement.public.review_title'))->assertSee(route('engagement.review', $this->business->slug))
            ->assertDontSee('reward')->assertDontSee('5 star');
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone)')->get(route('engagement.review', $this->business->slug))->assertRedirect(self::REVIEW);
        $this->assertSame(1, $this->in(fn () => LinkClick::where('link_type', 'google_review')->count()));

        // Owner can hide the card without losing the link.
        $this->actingAs($this->owner)->put(route('dashboard.engagement.reviews.update'), ['google_review_url' => self::REVIEW, 'show_review_card' => 0]);
        auth()->logout();
        $this->get('/'.$this->business->slug)->assertDontSee(__('engagement.public.review_title'));
    }

    /* ───────────── Survey ───────────── */

    public function test_survey_answers_are_stored_once_per_phone_per_day_and_visible_only_to_the_business(): void
    {
        $survey = app(EngagementService::class)->survey($this->business);
        [$q1, $q2] = array_column($survey->questions, 'id');

        $this->get(route('engagement.survey', $this->business->slug))->assertOk()->assertSee('How was your visit today?');
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q2 => 'Faster service']])->assertSessionHasErrors('answers.'.$q1);
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q1 => '7']])->assertSessionHasErrors('answers.'.$q1);
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q1 => '4', $q2 => '<b>Faster</b> service']])->assertSessionHas('survey_done', 'saved');
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q1 => '1']])->assertSessionHas('survey_done', 'already');
        $this->phone('b');
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q1 => '2']])->assertSessionHas('survey_done', 'saved');

        $this->assertSame(2, $this->in(fn () => SurveyResponse::count()));
        $this->actingAs($this->owner)->get(route('dashboard.engagement.survey'))->assertOk()
            ->assertSee('3 <span', false) // average (4 + 2) / 2
            ->assertSee('&lt;b&gt;Faster&lt;/b&gt; service', false); // escaped

        // Another business never sees these answers.
        $other = Business::factory()->create();
        $this->unlock($other);
        $this->assertSame(0, $this->in(fn () => SurveyResponse::count(), $other));
    }

    public function test_survey_questions_owner_only_validated_and_old_answers_keep_their_question(): void
    {
        $survey = app(EngagementService::class)->survey($this->business);
        $q1 = $survey->questions[0]['id'];
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q1 => '5']]);

        $staff = User::factory()->staff($this->business)->create();
        $staff->permissions()->attach(Permission::where('key', 'survey.view')->value('id'));
        $this->actingAs($staff->fresh())->get(route('dashboard.engagement.survey'))->assertOk()->assertDontSee(__('engagement.owner.edit_questions'));
        $this->actingAs($staff->fresh())->get(route('dashboard.engagement.survey.edit'))->assertForbidden();

        $this->actingAs($this->owner)->put(route('dashboard.engagement.survey.update'), ['q' => [['type' => 'choice', 'text_en' => 'Pick', 'options_en' => "Only one"]], 'is_active' => 1])
            ->assertSessionHasErrors('q.0.options_en');
        $this->actingAs($this->owner)->put(route('dashboard.engagement.survey.update'), ['q' => [['type' => 'text', 'text_en' => '', 'text_ar' => '']]])->assertSessionHasErrors('q');
        $this->actingAs($this->owner)->put(route('dashboard.engagement.survey.update'), ['q' => [
            ['id' => $q1, 'type' => 'rating', 'text_en' => 'Rate us', 'required' => 1],
            ['type' => 'choice', 'text_en' => 'How did you find us?', 'text_ar' => 'كيف عرفتنا؟', 'options_en' => "Friends\nInstagram\nWalking by", 'options_ar' => "أصدقاء\nإنستغرام\nمرور"],
            ['type' => 'text', 'text_en' => '', 'text_ar' => ''],
        ], 'is_active' => 1, 'show_survey_card' => 1])->assertRedirect(route('dashboard.engagement.survey'));

        $survey = $this->in(fn () => Survey::first());
        $this->assertCount(2, $survey->questions);
        $this->assertSame($q1, $survey->questions[0]['id']); // same type → results kept
        $this->assertSame(['Friends', 'Instagram', 'Walking by'], $survey->questions[1]['options_en']);
        $old = $this->in(fn () => SurveyResponse::first());
        $this->assertSame('How was your visit today?', $old->answers[0]['text_en']); // the answer keeps the question it answered

        $this->phone('c');
        $this->travel(2)->minutes();
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q1 => '3', $survey->questions[1]['id'] => '9']])->assertSessionHasErrors();
        $this->post(route('engagement.survey.submit', $this->business->slug), ['answers' => [$q1 => '3', $survey->questions[1]['id'] => '1']])->assertSessionHas('survey_done', 'saved');
        $this->actingAs($this->owner)->get(route('dashboard.engagement.survey'))->assertSee('Instagram');
        $this->assertTrue($this->platform(fn () => AuditLog::where('action', 'survey.updated')->exists()));

        // Closed survey: page and card gone.
        $this->actingAs($this->owner)->put(route('dashboard.engagement.survey.update'), ['q' => [['id' => $q1, 'type' => 'rating', 'text_en' => 'Rate us']], 'is_active' => 0, 'show_survey_card' => 1]);
        auth()->logout();
        $this->get(route('engagement.survey', $this->business->slug))->assertNotFound();
        $this->get('/'.$this->business->slug)->assertDontSee(__('engagement.public.survey_card'));
    }

    /* ───────────── Monthly draw ───────────── */

    public function test_customer_joins_the_draw_once_per_phone_per_month(): void
    {
        $this->get('/'.$this->business->slug)->assertSee(__('engagement.public.draw_card'))->assertSee(route('engagement.draw', $this->business->slug));
        $this->get(route('engagement.draw', $this->business->slug))->assertOk()->assertSee('December 2026');
        $this->post(route('engagement.draw.enter', $this->business->slug), ['name' => 'Rami', 'phone' => '+96170111222'])->assertSessionHasErrors('consent');
        $this->post(route('engagement.draw.enter', $this->business->slug), ['name' => 'Rami', 'phone' => 'abc', 'consent' => 1])->assertSessionHasErrors('phone');
        $this->enter()->assertSessionHas('draw_result', 'joined');
        $this->enter('Rami again', '0096170111222')->assertSessionHas('draw_result', 'already'); // same number, other format

        $entry = $this->in(fn () => DrawEntry::first());
        $this->assertSame('+96170111222', $entry->phone);
        $this->assertSame('2026-12', $this->in(fn () => Draw::first()->month));
        $this->assertArrayNotHasKey('device_hash', $entry->toArray());

        // Same phone (device) can add a few people, then it stops.
        $this->enter('Bea', '+96170000002');
        $this->enter('Cal', '+96170000003');
        $this->travel(2)->minutes(); // public posts are rate limited per minute
        $this->enter('Dan', '+96170000004')->assertSessionHas('draw_result', 'device_limit');

        // Next month is a new draw.
        $this->travelTo(now()->setDate(2027, 1, 2));
        $this->enter()->assertSessionHas('draw_result', 'joined');
        $this->assertSame(2, $this->in(fn () => Draw::count()));
    }

    public function test_draw_month_follows_the_business_timezone(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-31 23:30', 'UTC')); // already January in Beirut
        $this->enter();
        $this->assertSame('2027-01', $this->in(fn () => Draw::first()->month));
    }

    public function test_draw_is_not_connected_to_reviews_or_the_survey(): void
    {
        $this->setReviewUrl();
        $page = $this->get(route('engagement.draw', $this->business->slug))->assertOk();
        $page->assertDontSee(self::REVIEW)->assertDontSee(route('engagement.review', $this->business->slug))->assertSee(__('engagement.public.draw_rules'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('draw_entries', 'review'));
        foreach (\Illuminate\Support\Facades\Schema::getColumnListing('draw_entries') as $col) {
            $this->assertStringNotContainsString('review', $col);
            $this->assertStringNotContainsString('survey', $col);
        }
        $this->assertStringNotContainsString(route('engagement.draw', $this->business->slug), $this->get(route('engagement.review', $this->business->slug))->headers->get('Location'));
    }

    public function test_owner_picks_at_random_can_pick_again_and_confirms(): void
    {
        $this->enter('Rami', '+96170000001');
        $this->phone('b');
        $this->enter('Lina', '+96170000002');
        $this->phone('c');
        $this->enter('Omar', '+96170000003');
        $draw = $this->in(fn () => Draw::first());

        $this->actingAs($this->owner)->get(route('dashboard.engagement.draw'))->assertOk()->assertSee('December 2026');
        $this->actingAs($this->owner)->get(route('dashboard.engagement.draw.month', $draw))->assertOk()->assertSee('Lina')->assertSee('+96170000002');
        $this->actingAs($this->owner)->post(route('dashboard.engagement.draw.action', [$draw, 'confirm']))->assertSessionHasErrors('draw'); // nothing picked yet

        $this->actingAs($this->owner)->post(route('dashboard.engagement.draw.action', [$draw, 'pick']))->assertRedirect(route('dashboard.engagement.draw.month', $draw));
        $draw->refresh();
        $this->assertSame('drawn', $draw->status);
        $first = $draw->winner_entry_id;
        $this->assertNotNull($first);
        $this->assertSame(3, $draw->entries_at_draw);
        $this->actingAs($this->owner)->post(route('dashboard.engagement.draw.action', [$draw, 'pick']))->assertSessionHasErrors('draw'); // no second first pick

        // Entries are closed after the pick.
        auth()->logout();
        $this->phone('d');
        $this->enter('Late', '+96170000009')->assertSessionHas('draw_result', 'closed');
        $this->get('/'.$this->business->slug)->assertDontSee(__('engagement.public.draw_card'));

        $this->actingAs($this->owner)->get(route('dashboard.engagement.draw.month', $draw))->assertSee('data-wheel', false);
        $this->actingAs($this->owner)->post(route('dashboard.engagement.draw.action', [$draw, 'again']));
        $draw->refresh();
        $this->assertNotSame($first, $draw->winner_entry_id);
        $this->assertNotNull($this->in(fn () => DrawEntry::find($first)->passed_over_at));
        $this->assertSame(2, $draw->entries_at_draw);

        $this->actingAs($this->owner)->post(route('dashboard.engagement.draw.action', [$draw, 'confirm']));
        $draw->refresh();
        $this->assertSame('confirmed', $draw->status);
        $this->actingAs($this->owner)->post(route('dashboard.engagement.draw.action', [$draw, 'again']))->assertSessionHasErrors('draw'); // final
        foreach (['draw.picked', 'draw.picked_again', 'draw.confirmed'] as $a) {
            $this->assertTrue($this->platform(fn () => AuditLog::where('action', $a)->where('business_id', $this->business->id)->exists()), $a);
        }

        // Next month: history shows the winner.
        $this->travelTo(now()->setDate(2027, 1, 5));
        $winner = $this->in(fn () => DrawEntry::find($draw->winner_entry_id));
        $this->actingAs($this->owner)->get(route('dashboard.engagement.draw'))->assertSee('January 2027')->assertSee($winner->name)->assertSee($winner->phone);
    }

    public function test_pick_is_random_across_entries(): void
    {
        $svc = app(EngagementService::class);
        $draw = $svc->currentDraw($this->business);
        $this->in(function () use ($draw) {
            foreach (range(1, 4) as $i) {
                $e = new DrawEntry;
                $e->forceFill(['business_id' => $this->business->id, 'draw_id' => $draw->id, 'name' => "P$i", 'phone' => "+9617000000$i", 'device_hash' => str_repeat((string) $i, 64), 'created_at' => now()])->save();
            }
        });
        $seen = [];
        for ($k = 0; $k < 40; $k++) {
            $this->in(fn () => Draw::whereKey($draw->id)->update(['status' => 'open', 'winner_entry_id' => null]));
            $seen[$svc->pick($this->business, $draw, $this->owner)->winner_entry_id] = true;
        }
        $this->assertGreaterThanOrEqual(3, count($seen)); // 4 entries, 40 picks: all but impossible to see fewer than 3
    }

    public function test_draw_prize_and_card_settings(): void
    {
        $draw = app(EngagementService::class)->currentDraw($this->business);
        $this->actingAs($this->owner)->put(route('dashboard.engagement.draw.update', $draw), ['prize_en' => 'Brunch for two', 'prize_ar' => 'فطور لشخصين', 'card' => 1, 'show_draw_card' => 1])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/'.$this->business->slug)->assertSee('Brunch for two');
        $this->get('/'.$this->business->slug.'?lang=ar')->assertSee('فطور لشخصين')->assertSee(__('engagement.public.draw_card', [], 'ar'));
        $this->actingAs($this->owner)->put(route('dashboard.engagement.draw.update', $draw), ['prize_en' => 'Brunch for two', 'card' => 1, 'show_draw_card' => 0]);
        auth()->logout();
        $this->get('/'.$this->business->slug)->assertDontSee(__('engagement.public.draw_card'));
        $this->get(route('engagement.draw', $this->business->slug))->assertOk(); // the entry page itself still works (e.g. from a QR code)
        $this->assertTrue($this->platform(fn () => AuditLog::where('action', 'draw.prize_updated')->exists()));
    }

    /* ───────────── Isolation and permissions ───────────── */

    public function test_tenant_isolation_and_staff_permissions(): void
    {
        $this->enter();
        $draw = $this->in(fn () => Draw::first());

        $other = Business::factory()->create();
        $this->unlock($other);
        $ownerB = User::factory()->owner($other)->create();
        $this->actingAs($ownerB)->get(route('dashboard.engagement.draw.month', $draw))->assertNotFound();
        $this->actingAs($ownerB)->post(route('dashboard.engagement.draw.action', [$draw, 'pick']))->assertNotFound();
        $this->actingAs($ownerB)->get(route('dashboard.engagement.draw'))->assertOk()->assertDontSee('Rami');
        $this->assertSame('open', $draw->fresh()->status);

        $staff = User::factory()->staff($this->business)->create();
        $this->actingAs($staff)->get(route('dashboard.engagement.draw'))->assertForbidden();
        $this->actingAs($staff)->get(route('dashboard.engagement.reviews'))->assertForbidden();
        $this->actingAs($staff)->get(route('dashboard.engagement.survey'))->assertForbidden();
        $staff->permissions()->attach(Permission::where('key', 'draw.manage')->value('id'));
        $this->actingAs($staff->fresh())->get(route('dashboard.engagement.draw'))->assertOk();
    }

    public function test_owner_screens_in_english_and_arabic(): void
    {
        $draw = app(EngagementService::class)->currentDraw($this->business);
        foreach (['en', 'ar'] as $lang) {
            $this->owner->forceFill(['locale' => $lang])->save();
            foreach ([route('dashboard.engagement.reviews'), route('dashboard.engagement.survey'), route('dashboard.engagement.survey.edit'), route('dashboard.engagement.draw'), route('dashboard.engagement.draw.month', $draw)] as $url) {
                $this->actingAs($this->owner)->get($url)->assertOk()->assertSee(__('owner.nav_engagement', [], $lang));
            }
        }
        auth()->logout();
        $this->get(route('engagement.survey', $this->business->slug).'?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('كيف كانت زيارتك اليوم؟');
        $this->get(route('engagement.draw', $this->business->slug).'?lang=ar')->assertOk()->assertSee(__('engagement.public.join', [], 'ar'));
    }
}
