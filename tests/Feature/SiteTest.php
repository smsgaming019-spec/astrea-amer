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

    private const PAGES = ['/', '/products', '/how-it-works', '/bundles', '/about', '/faq', '/contact'];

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

    public function test_arabic_links_keep_the_language(): void
    {
        $this->get('/?lang=ar')->assertSee(route('site.products').'?lang=ar', false);
        $this->get('/')->assertDontSee(route('site.products').'?lang=ar', false);
    }

    public function test_unknown_language_falls_back_to_english(): void
    {
        $this->get('/faq?lang=fr')->assertOk()->assertSee('<html lang="en"', false);
    }

    public function test_pricing_shows_only_current_prices_from_the_database(): void
    {
        $this->get('/bundles')->assertOk()->assertSee(__('web.bundles.price_on_request'));

        $bundle = $this->platform(fn () => Bundle::where('is_active', true)->orderBy('sort')->first());
        $this->platform(function () use ($bundle) {
            Price::create(['bundle_id' => null, 'period' => 'monthly', 'amount' => 123.00, 'currency' => 'AED']);
            Price::create(['bundle_id' => $bundle->id, 'period' => 'monthly', 'amount' => 45.50, 'currency' => 'AED']);
            Price::create(['bundle_id' => $bundle->id, 'period' => 'monthly', 'amount' => 999.00, 'currency' => 'AED', 'active_to' => now()->subDay()]);
        });

        $this->get('/bundles')->assertOk()
            ->assertSee('123')
            ->assertSee('45.50')
            ->assertDontSee('999')
            ->assertSee($bundle->label);
    }

    public function test_bundles_are_shown_as_unlocked_on_request(): void
    {
        $this->get('/bundles')->assertSee(__('web.bundles.on_request'))->assertSee('id="loyalty"', false);
        $this->get('/bundles?lang=ar')->assertSee(__('web.bundles.on_request', [], 'ar'));
    }

    public function test_merged_pages_redirect_to_their_new_place(): void
    {
        $this->get('/nfc-technology')->assertRedirect(route('site.how').'#nfc')->assertStatus(301);
        $this->get('/features?lang=ar')->assertRedirect(route('site.bundles', ['lang' => 'ar']).'#features');
    }

    public function test_unknown_address_shows_the_site_404(): void
    {
        $this->get('/products/nothing-here')->assertNotFound()->assertSee(__('web.notfound.headline'));
    }

    public function test_contact_details_come_from_config_only(): void
    {
        config(['astrea.contact_email' => null, 'astrea.contact_phone' => null]);
        $this->get('/contact')->assertSee(__('web.contact.pending'))->assertDontSee('mailto:', false);

        config(['astrea.contact_email' => 'hello@example.test']);
        $this->get('/contact')->assertSee('mailto:hello@example.test', false);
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
