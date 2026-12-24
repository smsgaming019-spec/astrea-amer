<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Price;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Phase 5: the marketing website — sessionless, bilingual, real prices only. */
class SiteTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['/', '/products', '/how-it-works', '/bundles', '/about', '/faq', '/contact', '/privacy', '/terms'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_page_opens_in_english_and_arabic_without_cookies(): void
    {
        foreach (self::PAGES as $path) {
            $en = $this->get($path)->assertOk()->assertSee('<html lang="en" dir="ltr"', false);
            $this->assertEmpty($en->headers->getCookies(), "$path set a cookie");
            $en->assertSee(route('login'), false);

            $ar = $this->get($path.'?lang=ar')->assertOk()->assertSee('<html lang="ar" dir="rtl"', false);
            $this->assertEmpty($ar->headers->getCookies(), "$path?lang=ar set a cookie");
        }
    }

    public function test_small_motion_drawings_show_with_a_pause_button(): void
    {
        foreach (['/' => 6, '/how-it-works' => 4, '/bundles' => 3] as $path => $count) {
            foreach (['', '?lang=ar'] as $lang) {
                $html = $this->get($path.$lang)->assertOk()->assertSee('data-mo-pause', false)->getContent();
                $this->assertSame($count, substr_count($html, ' data-mo>'), $path.$lang);
            }
        }
        $this->get('/?lang=ar')->assertSee(__('web.home.moments_title', [], 'ar'));
    }

    public function test_arabic_links_keep_the_language(): void
    {
        $this->get('/?lang=ar')->assertSee(route('site.products').'?lang=ar', false);
        $this->get('/')->assertDontSee(route('site.products').'?lang=ar', false);
    }

    public function test_unknown_language_falls_back_to_english(): void
    {
        $this->get('/faq?lang=fr')->assertOk()->assertSee('<html lang="en"', false);
    }

    public function test_pricing_shows_only_current_plan_prices_from_the_database(): void
    {
        // Seeded plan sheet prices: 10 / 15 / 25 USD a month, 12 months = 12 × monthly.
        $this->get('/bundles')->assertOk()->assertSee('10 USD')->assertSee('120 USD')->assertSee('300 USD');

        $growth = $this->platform(fn () => Bundle::where('key', 'growth')->first());
        $this->platform(function () use ($growth) {
            Price::where('bundle_id', $growth->id)->where('period', 'monthly')->update(['active_to' => now()->subDay()]);
            Price::create(['bundle_id' => $growth->id, 'period' => 'monthly', 'amount' => 45.50, 'currency' => 'USD', 'active_from' => now()->toDateString()]);
        });

        $this->get('/bundles')->assertOk()->assertSee('45.50')->assertSee($growth->label);
    }

    public function test_plans_are_shown_each_including_the_one_before(): void
    {
        $this->get('/bundles')->assertOk()
            ->assertSee('id="essential"', false)->assertSee('id="growth"', false)->assertSee('id="premium"', false)
            ->assertSee(trans_choice('plans.benefits_count', 5, ['count' => 5]))->assertSee(trans_choice('plans.benefits_count', 12, ['count' => 12]))->assertSee(trans_choice('plans.benefits_count', 19, ['count' => 19]))
            ->assertSee(__('plans.b.15'));
        $this->get('/bundles?lang=ar')->assertOk()->assertSee(__('plans.groups.loyalty', [], 'ar'))->assertSee(__('plans.b.1', [], 'ar'));
    }

    public function test_merged_pages_redirect_to_their_new_place(): void
    {
        $this->get('/nfc-technology')->assertRedirect(route('site.how').'#nfc-technology')->assertStatus(301);
        $this->get('/features?lang=ar')->assertRedirect(route('site.bundles', ['lang' => 'ar']).'#features');
    }

    public function test_unknown_address_shows_the_site_404(): void
    {
        $this->get('/products/nothing-here')->assertNotFound()->assertSee(__('web.notfound.headline'));
    }

    public function test_contact_details_come_from_config_until_saved(): void
    {
        config(['astrea.contact_email' => null, 'astrea.contact_phone' => null]);
        $this->get('/contact')->assertSee(__('web.contact.pending'))->assertDontSee('mailto:', false);

        config(['astrea.contact_email' => 'hello@example.test']);
        $this->get('/contact')->assertSee('mailto:hello@example.test', false);
    }

    public function test_privacy_and_terms_are_linked_everywhere_and_use_the_configured_email(): void
    {
        foreach (['/', '/faq', '/login'] as $path) {
            $this->get($path)->assertSee(route('site.privacy'), false)->assertSee(route('site.terms'), false);
        }
        $this->get('/privacy?lang=ar')->assertOk()->assertSee(__('web.legal.privacy.headline', [], 'ar'))->assertSee('القانون رقم 81');
        $this->get('/terms')->assertOk()->assertSee(__('web.legal.terms.headline'))->assertSee(__('web.legal.updated', ['date' => __('web.legal.date')]));

        config(['astrea.privacy_email' => null, 'astrea.contact_email' => null]);
        $this->get('/privacy')->assertSee(__('web.legal.write_pending'))->assertDontSee('mailto:', false);

        config(['astrea.privacy_email' => 'privacy@example.test']);
        $this->get('/terms')->assertSee('mailto:privacy@example.test', false);
    }

    public function test_pricing_shortcut_redirects(): void
    {
        $this->get('/pricing')->assertRedirect('/bundles#pricing');
    }

    public function test_the_card_qr_opens_the_website(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertMatchesRegularExpression('#<image href="data:image/svg\+xml;base64,[^"]+" width="1" height="1" data-card-qr/>#', $html);
    }

    public function test_site_paths_cannot_be_business_addresses(): void
    {
        foreach (['products', 'how-it-works', 'bundles', 'about', 'faq', 'contact', 'pricing'] as $slug) {
            $this->assertContains($slug, config('astrea.reserved_slugs'), "$slug must be reserved");
        }
    }
}
