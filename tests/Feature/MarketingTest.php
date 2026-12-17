<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\BusinessFeature;
use App\Models\Campaign;
use App\Models\Event;
use App\Models\Feature;
use App\Models\Media;
use App\Models\Offer;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\Permission;
use App\Models\Theme;
use App\Models\User;
use App\Services\PageService;
use App\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 6 — Bundle Two: offers, events, themes, campaigns (no coupons). */
class MarketingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->travelTo(now()->setTime(10, 0)); // stable clock
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut', 'currency' => 'USD', 'default_locale' => 'en']);
        $this->owner = User::factory()->owner($this->business)->create();
        $this->publishPage($this->business);
        $this->unlock($this->business);
    }

    private function publishPage(Business $b): void
    {
        $pages = app(PageService::class);
        $this->platform(fn () => $pages->publish($pages->ensure($b, $this->admin), $this->admin));
    }

    private function unlock(Business $b): void
    {
        $bundle = $this->platform(fn () => Bundle::where('key', 'marketing')->first());
        app(SubscriptionService::class)->create($b, $bundle, ['period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonths(2), 'grace_days' => 3], $this->admin);
    }

    private function lockFeature(string $key): void
    {
        $this->platform(fn () => BusinessFeature::where('business_id', $this->business->id)->where('feature_id', Feature::where('key', $key)->value('id'))->update(['status' => 'locked']));
    }

    private function in(callable $fn, ?Business $b = null): mixed
    {
        return app(TenantContext::class)->forBusiness(($b ?? $this->business)->id, $fn);
    }

    /** Owner input format, in the business timezone. */
    private function local(\DateTimeInterface $t): string
    {
        return \Carbon\Carbon::instance($t)->setTimezone('Asia/Beirut')->format('Y-m-d\TH:i');
    }

    private function page()
    {
        return $this->get('/'.$this->business->slug);
    }

    private function offer(array $over = []): Offer
    {
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.store'), $over + ['name_en' => 'Latte', 'name_ar' => 'لاتيه', 'old_price' => '5', 'new_price' => '3.50', 'is_active' => 1])
            ->assertRedirect(route('dashboard.marketing.offers'));
        auth()->logout();

        return $this->in(fn () => Offer::latest('id')->first());
    }

    private function event(array $over = []): Event
    {
        $this->actingAs($this->owner)->post(route('dashboard.marketing.events.store'), $over + [
            'name_en' => 'Happy Hour', 'type' => 'happy_hour', 'banner_en' => 'Two for one',
            'starts_at' => $this->local(now()->subHour()), 'ends_at' => $this->local(now()->addHours(2)), 'is_active' => 1,
            'items' => [['kind' => 'discount', 'value' => '-20%', 'description_en' => 'All drinks'], ['kind' => 'free_item', 'value' => '', 'description_en' => '']],
        ])->assertRedirect(route('dashboard.marketing.events'));
        auth()->logout();

        return $this->in(fn () => Event::latest('id')->first());
    }

    private function campaign(array $over = []): Campaign
    {
        $res = $this->actingAs($this->owner)->post(route('dashboard.marketing.campaigns.store'), $over + [
            'name' => 'December', 'starts_at' => $this->local(now()->subHour()), 'ends_at' => $this->local(now()->addDays(3)),
        ]);
        $res->assertSessionHasNoErrors();
        auth()->logout();

        return $this->in(fn () => Campaign::latest('id')->first());
    }

    private function themeId(string $key): int
    {
        return Theme::where('key', $key)->value('id');
    }

    public function test_locked_bundle_hides_everything_and_blocks_the_screens(): void
    {
        $other = Business::factory()->create();
        $otherOwner = User::factory()->owner($other)->create();
        foreach (['offers', 'events', 'campaigns'] as $p) {
            $this->actingAs($otherOwner)->get(route('dashboard.marketing.'.$p))->assertForbidden();
        }
        $this->put(route('dashboard.page.theme'), ['theme' => 'ink-gold'])->assertForbidden();

        // Rows that exist while the feature is locked are not shown on the page.
        $this->offer();
        $this->lockFeature('offers');
        $this->page()->assertOk()->assertDontSee('Latte');
    }

    public function test_offer_is_stored_in_utc_shown_with_struck_old_price_and_logged(): void
    {
        $o = $this->offer(['starts_at' => '2026-01-01T09:00']);
        $this->assertSame('2026-01-01 07:00:00', $o->starts_at->toDateTimeString()); // Beirut is UTC+2 in winter
        $this->assertSame('USD', $o->currency);
        $this->assertTrue(AuditLog::where('action', 'offer.created')->exists());

        $html = $this->page()->assertOk()->assertSee('Latte')->assertSee('<s>', false)->getContent();
        $this->assertStringContainsString('3.50', $html);

        // Arabic name on the Arabic page.
        $this->get('/'.$this->business->slug.'?lang=ar')->assertSee('لاتيه');
    }

    public function test_offer_prices_and_dates_are_validated(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('dashboard.marketing.offers.store'), ['name_en' => 'X', 'old_price' => '3', 'new_price' => '5', 'is_active' => 1])->assertSessionHasErrors('old_price');
        $this->post(route('dashboard.marketing.offers.store'), ['name_en' => 'X', 'new_price' => '5', 'starts_at' => '2026-02-02T10:00', 'ends_at' => '2026-02-01T10:00'])->assertSessionHasErrors('ends_at');
        $this->post(route('dashboard.marketing.offers.store'), ['new_price' => '5'])->assertSessionHasErrors('name_en');
        $this->assertSame(0, $this->in(fn () => Offer::count()));
    }

    public function test_offer_appears_and_disappears_with_its_dates(): void
    {
        $this->offer(['name_en' => 'Later', 'starts_at' => $this->local(now()->addDay())]);
        $this->offer(['name_en' => 'Ending', 'ends_at' => $this->local(now()->addHour())]);
        $this->offer(['name_en' => 'Hidden', 'is_active' => 0]);
        $this->page()->assertDontSee('Later')->assertSee('Ending')->assertDontSee('Hidden');

        $this->travelTo(now()->addHours(2));
        $this->page()->assertDontSee('Ending');
        $this->travelTo(now()->addDay());
        $this->page()->assertSee('Later');
    }

    public function test_offer_image_is_reencoded_and_removed_with_the_offer(): void
    {
        $o = $this->offer(['image' => UploadedFile::fake()->image('cake.jpg', 800, 600)]);
        $media = $this->in(fn () => Media::findOrFail($o->media_id));
        $this->assertSame('image/webp', $media->mime);
        Storage::disk('local')->assertExists($media->path);
        $this->page()->assertSee(route('media.show', $media->uuid), false);

        $this->actingAs($this->owner)->delete(route('dashboard.marketing.offers.destroy', $o))->assertRedirect();
        Storage::disk('local')->assertMissing($media->path);
        $this->assertSame(0, $this->in(fn () => Offer::count() + Media::count()));
        $this->assertTrue(AuditLog::where('action', 'offer.deleted')->exists());
    }

    public function test_another_business_cannot_see_or_edit_an_offer(): void
    {
        $o = $this->offer();
        $other = Business::factory()->create();
        $this->unlock($other);
        $this->publishPage($other);
        $otherOwner = User::factory()->owner($other)->create();
        $this->actingAs($otherOwner)->get(route('dashboard.marketing.offers.edit', $o))->assertNotFound();
        $this->post(route('dashboard.marketing.offers.update', $o), ['name_en' => 'Hacked', 'new_price' => '1'])->assertNotFound();
        $this->delete(route('dashboard.marketing.offers.destroy', $o))->assertNotFound();
        $this->get(route('dashboard.marketing.offers'))->assertDontSee('Latte');
        auth()->logout();
        $this->get('/'.$other->slug)->assertDontSee('Latte');
        $this->assertSame('Latte', $this->in(fn () => $o->fresh()->name_en));
    }

    public function test_live_event_shows_banner_countdown_and_deals_then_reverts(): void
    {
        $e = $this->event();
        $this->assertSame(1, $this->in(fn () => $e->items()->count())); // the empty line was skipped
        $this->page()->assertSee('Happy Hour')->assertSee('Two for one')->assertSee('-20%')->assertSee('All drinks')
            ->assertSee('data-ends="'.$e->ends_at->toIso8601String().'"', false)->assertSee('02:00:00', false);

        $this->travelTo(now()->addHours(3));
        $this->page()->assertDontSee('Two for one');
    }

    public function test_paused_or_future_events_are_not_shown(): void
    {
        $this->event(['is_active' => 0]);
        $this->event(['banner_en' => 'Weekend party', 'starts_at' => $this->local(now()->addDay()), 'ends_at' => $this->local(now()->addDays(2))]);
        $this->page()->assertDontSee('Two for one')->assertDontSee('Weekend party');
    }

    public function test_event_theme_applies_only_while_live_and_only_with_the_themes_feature(): void
    {
        $this->event(['theme_id' => $this->themeId('festive')]);
        $this->page()->assertSee('--bg: #5b0f17', false)->assertSee('links-outline', false);

        $this->lockFeature('themes');
        $this->page()->assertDontSee('--bg: #5b0f17', false);
    }

    public function test_owner_applies_a_theme_to_the_draft_and_publish_shows_it(): void
    {
        $this->actingAs($this->owner)->put(route('dashboard.page.theme'), ['theme' => 'ivory-editorial'])->assertRedirect();
        $draft = $this->in(fn () => PageVersion::find(Page::first()->draft_version_id));
        $this->assertSame('ivory-editorial', $draft->settings['theme']);
        $this->assertSame('#f4efe6', $draft->settings['colors']['background']);
        auth()->logout();
        $this->page()->assertDontSee('#f4efe6', false); // not published yet

        $this->actingAs($this->owner)->post(route('dashboard.page.publish'))->assertRedirect();
        auth()->logout();
        $this->page()->assertSee('--bg: #f4efe6', false)->assertSee('font-serif', false);

        $this->actingAs($this->owner)->put(route('dashboard.page.theme'), ['theme' => 'nope'])->assertSessionHasErrors('theme');
        $this->get(route('dashboard.page.edit'))->assertSee(__('marketing.theme_title'));
    }

    public function test_campaign_controls_its_items_and_theme_and_never_changes_the_page(): void
    {
        $settingsBefore = $this->in(fn () => PageVersion::find(Page::first()->published_version_id)->settings);
        $o = $this->offer(['name_en' => 'Gift box']);
        $c = $this->campaign(['offers' => [$o->id], 'theme_id' => $this->themeId('festive')]);

        // Draft campaign: its offer is held back.
        $this->assertSame('draft', $c->state());
        $this->page()->assertDontSee('Gift box');

        $this->actingAs($this->owner)->post(route('dashboard.marketing.campaigns.action', [$c, 'activate']))->assertRedirect();
        auth()->logout();
        $this->page()->assertSee('Gift box')->assertSee('--bg: #5b0f17', false);

        $this->actingAs($this->owner)->post(route('dashboard.marketing.campaigns.action', [$c, 'pause']));
        auth()->logout();
        $this->page()->assertDontSee('Gift box')->assertDontSee('#5b0f17', false);

        $this->actingAs($this->owner)->post(route('dashboard.marketing.campaigns.action', [$c, 'resume']));
        $this->post(route('dashboard.marketing.campaigns.action', [$c, 'cancel']));
        auth()->logout();
        $this->page()->assertDontSee('Gift box')->assertDontSee('#5b0f17', false);

        $this->assertSame($settingsBefore, $this->in(fn () => PageVersion::find(Page::first()->published_version_id)->settings));
        foreach (['created', 'activate', 'pause', 'resume', 'cancel'] as $a) {
            $this->assertTrue(AuditLog::where('action', 'campaign.'.$a)->exists(), $a);
        }
    }

    public function test_campaign_goes_live_on_its_start_and_completes_on_its_end(): void
    {
        $o = $this->offer(['name_en' => 'Gift box']);
        $c = $this->campaign(['offers' => [$o->id], 'starts_at' => $this->local(now()->addDay()), 'ends_at' => $this->local(now()->addDays(2))]);
        $this->actingAs($this->owner)->post(route('dashboard.marketing.campaigns.action', [$c, 'activate']));
        auth()->logout();
        $this->assertSame('scheduled', $this->in(fn () => $c->fresh()->state()));
        $this->page()->assertDontSee('Gift box');

        $this->travelTo(now()->addDay()->addMinute());
        $this->page()->assertSee('Gift box');
        $this->travelTo(now()->addDay());
        $this->assertSame('completed', $this->in(fn () => $c->fresh()->state()));
        $this->page()->assertDontSee('Gift box');
    }

    public function test_campaign_preview_shows_the_overlay_without_going_live(): void
    {
        $o = $this->offer(['name_en' => 'Gift box']);
        $c = $this->campaign(['offers' => [$o->id], 'theme_id' => $this->themeId('midnight')]);
        $this->actingAs($this->owner)->get(route('dashboard.marketing.campaigns.preview', $c))
            ->assertOk()->assertSee('Gift box')->assertSee('--bg: #0f1a2b', false)->assertSee(__('marketing.public.campaign_preview_flag', ['name' => 'December']));
        auth()->logout();
        $this->page()->assertDontSee('Gift box');
    }

    public function test_campaign_conflicts_are_refused(): void
    {
        $o = $this->offer();
        $this->campaign(['offers' => [$o->id], 'theme_id' => $this->themeId('festive')]);
        $this->actingAs($this->owner);
        $this->post(route('dashboard.marketing.campaigns.store'), ['name' => 'Two', 'starts_at' => $this->local(now()), 'ends_at' => $this->local(now()->addDay()), 'theme_id' => $this->themeId('midnight')])
            ->assertSessionHasErrors('theme_id');
        $this->post(route('dashboard.marketing.campaigns.store'), ['name' => 'Three', 'starts_at' => $this->local(now()), 'ends_at' => $this->local(now()->addDay()), 'offers' => [$o->id]])
            ->assertSessionHasErrors('offers');
        // No overlap → allowed.
        $this->post(route('dashboard.marketing.campaigns.store'), ['name' => 'Later', 'starts_at' => $this->local(now()->addDays(5)), 'ends_at' => $this->local(now()->addDays(6)), 'offers' => [$o->id], 'theme_id' => $this->themeId('midnight')])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $this->in(fn () => Campaign::count()));
    }

    public function test_campaign_rules_for_state_changes_and_deletion(): void
    {
        $c = $this->campaign();
        $this->actingAs($this->owner);
        $this->post(route('dashboard.marketing.campaigns.action', [$c, 'pause']))->assertSessionHasErrors('campaign');
        $this->post(route('dashboard.marketing.campaigns.action', [$c, 'activate']));
        $this->delete(route('dashboard.marketing.campaigns.destroy', $c))->assertSessionHasErrors('campaign');
        $this->post(route('dashboard.marketing.campaigns.action', [$c, 'cancel']));
        $this->put(route('dashboard.marketing.campaigns.update', $c), ['name' => 'X', 'starts_at' => $this->local(now()), 'ends_at' => $this->local(now()->addDay())])->assertSessionHasErrors('name');
        $this->delete(route('dashboard.marketing.campaigns.destroy', $c))->assertRedirect(route('dashboard.marketing.campaigns'));
        $this->assertSame(0, $this->in(fn () => Campaign::count()));
    }

    public function test_campaign_cannot_use_another_business_items(): void
    {
        $other = Business::factory()->create();
        $this->unlock($other);
        $otherOwner = User::factory()->owner($other)->create();
        $this->actingAs($otherOwner)->post(route('dashboard.marketing.offers.store'), ['name_en' => 'Theirs', 'new_price' => '1', 'is_active' => 1]);
        $theirs = $this->in(fn () => Offer::first(), $other);

        $this->actingAs($this->owner)->post(route('dashboard.marketing.campaigns.store'), ['name' => 'Mine', 'starts_at' => $this->local(now()), 'ends_at' => $this->local(now()->addDay()), 'offers' => [$theirs->id]])
            ->assertSessionHasErrors('offers');
    }

    public function test_staff_need_the_matching_permission(): void
    {
        $staff = User::factory()->staff($this->business)->create();
        $this->actingAs($staff)->get(route('dashboard.marketing.offers'))->assertForbidden();
        $staff->permissions()->attach(Permission::where('key', 'offers.manage')->value('id'));
        $staff = $staff->fresh();
        $this->actingAs($staff)->get(route('dashboard.marketing.offers'))->assertOk();
        $this->get(route('dashboard.marketing.events'))->assertOk();
        $this->get(route('dashboard.marketing.campaigns'))->assertForbidden();
    }

    public function test_owner_screens_render_in_both_languages(): void
    {
        $o = $this->offer();
        $e = $this->event();
        $c = $this->campaign(['offers' => [$o->id], 'events' => [$e->id]]);
        foreach (['en', 'ar'] as $locale) {
            $this->owner->forceFill(['locale' => $locale])->save();
            $this->actingAs($this->owner);
            $dir = 'dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"';
            foreach ([route('dashboard.marketing.offers'), route('dashboard.marketing.offers.create'), route('dashboard.marketing.offers.edit', $o), route('dashboard.marketing.events'), route('dashboard.marketing.events.create'),
                route('dashboard.marketing.events.edit', $e), route('dashboard.marketing.campaigns'), route('dashboard.marketing.campaigns.create'), route('dashboard.marketing.campaigns.edit', $c)] as $url) {
                $this->get($url)->assertOk()->assertSee($dir, false);
            }
        }
        $this->get(route('dashboard.home'))->assertSee(__('owner.nav_marketing', [], 'ar'));
    }

    public function test_super_admin_manages_themes_with_readable_colours(): void
    {
        $this->actingAs($this->owner)->get(route('admin.themes.index'))->assertForbidden();

        $this->signInAdmin();
        $this->get(route('admin.themes.index'))->assertOk()->assertSee('Festive');
        $base = ['key' => 'sea', 'name_en' => 'Sea', 'name_ar' => 'البحر', 'font' => 'sans', 'links' => 'block', 'is_active' => 1];
        $this->post(route('admin.themes.store'), $base + ['colors' => ['background' => '#ffffff', 'text' => '#eeeeee', 'accent' => '#0a5c8a']])->assertSessionHasErrors('colors.text');
        $this->post(route('admin.themes.store'), $base + ['colors' => ['background' => '#ffffff', 'text' => '#10202a', 'accent' => '#0a5c8a']])->assertRedirect(route('admin.themes.index'));
        $this->assertTrue(Theme::where('key', 'sea')->where('is_system', false)->exists());
        $this->assertTrue(AuditLog::where('action', 'theme.created')->exists());

        // The base theme cannot be switched off.
        $baseTheme = Theme::where('key', 'astrea-base')->first();
        $this->put(route('admin.themes.update', $baseTheme), ['name_en' => 'Base', 'name_ar' => 'أساس', 'colors' => ['background' => '#ffffff', 'text' => '#0a0a0a', 'accent' => '#d6001c'], 'font' => 'sans', 'links' => 'line', 'is_active' => 0]);
        $this->assertTrue($baseTheme->fresh()->is_active);
    }
}
