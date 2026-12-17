<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Support\Demo\DemoData;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Phase 6 — interactive bundle demos: sample data only, isolated from every real business. */
class DemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_demo_pages_render_in_english_and_arabic(): void
    {
        $this->get('/demos')->assertOk()->assertSee(__('demo.index.headline'))
            ->assertSee(route('site.demo', 'loyalty'))->assertSee(route('site.demo', 'marketing'))->assertSee(route('site.demo', 'engagement'));
        $this->get('/demos?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee(__('demo.index.headline', [], 'ar'));

        foreach (DemoData::BUNDLES as $bundle) {
            $this->get('/demos/'.$bundle)->assertOk()
                ->assertSee('data-demo="'.$bundle.'"', false)
                ->assertSee('id="demo-data"', false)
                ->assertSee(__('demo.sample_tag'))
                ->assertSee(__('demo.isolation'));
            $this->get('/demos/'.$bundle.'?lang=ar')->assertOk()->assertSee(__('demo.sample_tag', [], 'ar'));
        }
        $this->get('/demos/loyalty')->assertSee('Lumière Studio')->assertSee(__('demo.loyalty.tap'));
        $this->get('/demos/marketing')->assertSee('Midnight')->assertSee(__('demo.marketing.o_theme'));
        $this->get('/demos/engagement')->assertSee(__('engagement.public.review_title'))->assertSee(__('engagement.owner.spin'));
    }

    public function test_unknown_demo_is_not_found(): void
    {
        $this->get('/demos/coupons')->assertNotFound();
        $this->get('/demos/admin')->assertNotFound();
    }

    public function test_demos_never_write_and_never_touch_business_data(): void
    {
        $business = Business::factory()->create(['name_en' => 'Real Customer Business']);
        $queries = [];
        DB::listen(function ($q) use (&$queries) { $queries[] = strtolower($q->sql); });

        foreach (['/demos', ...array_map(fn ($b) => '/demos/'.$b, DemoData::BUNDLES)] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Real Customer Business');
        }

        foreach ($queries as $sql) {
            $this->assertDoesNotMatchRegularExpression('/^\s*(insert|update|delete|replace)\b/', $sql, $sql);
            foreach (['businesses', 'loyalty_', 'offers', 'events', 'campaign', 'draw', 'survey', 'page_visits', 'link_clicks', 'users'] as $table) {
                $this->assertStringNotContainsString('`'.$table, $sql, "Demo read business data: $sql");
            }
        }
        $this->assertNull($business->fresh()->deleted_at);
    }

    public function test_demo_json_is_safe_inside_the_page(): void
    {
        $html = $this->get('/demos/engagement')->getContent();
        preg_match('#<script type="application/json" id="demo-data">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m);
        $payload = json_decode($m[1], true);
        $this->assertSame('engagement', $payload['bundle']);
        $this->assertCount(6, $payload['data']['entries']);
        $this->assertStringNotContainsString('</', $m[1]); // cannot close the script tag
    }

    public function test_site_navigation_and_owner_bundles_link_to_the_demos(): void
    {
        $this->get('/')->assertSee(route('site.demos'))->assertSee(__('site.nav.demos'));
        $business = Business::factory()->create();
        $owner = User::factory()->owner($business)->create();
        $this->actingAs($owner)->get(route('dashboard.bundles.index'))->assertOk()
            ->assertSee(route('site.demo', 'loyalty'))->assertSee(route('site.demo', 'engagement'))->assertSee(__('owner.demo_link'));
    }
}
