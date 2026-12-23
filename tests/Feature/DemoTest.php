<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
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

    public function test_demo_page_renders_all_three_bundles_in_english_and_arabic(): void
    {
        $this->get('/demos')->assertOk()->assertSee(__('web.demos.headline'))
            ->assertSee('data-demo="essential"', false)->assertSee('data-demo="loyalty"', false)->assertSee('data-demo="marketing"', false)->assertSee('data-demo="engagement"', false)
            ->assertSee(__('web.demos.sample'))->assertSee(__('web.demos.isolation'))
            ->assertSee('id="site-strings"', false);
        $this->get('/demos?lang=ar')->assertOk()->assertSee('dir="rtl"', false)
            ->assertSee(__('web.demos.headline', [], 'ar'))->assertSee(__('web.demos.sample', [], 'ar'));
    }

    public function test_old_bundle_demo_links_open_the_right_tab(): void
    {
        foreach (['essential', 'loyalty', 'marketing', 'engagement'] as $bundle) {
            $this->get('/demos/'.$bundle)->assertStatus(301)->assertRedirect(route('site.demos').'#'.$bundle);
            $this->get('/demos/'.$bundle.'?lang=ar')->assertRedirect(route('site.demos', ['lang' => 'ar']).'#'.$bundle);
        }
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

        foreach (['/demos', '/demos?lang=ar'] as $url) {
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

    public function test_page_strings_are_safe_inside_the_page(): void
    {
        $html = $this->get('/demos?lang=ar')->getContent();
        preg_match('#<script type="application/json" id="site-strings">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m);
        $strings = json_decode($m[1], true);
        $this->assertSame(__('webjs', [], 'ar')['l.tap'], $strings['l.tap']);
        $this->assertStringNotContainsString('</', $m[1]); // cannot close the script tag
    }

    public function test_site_navigation_and_owner_bundles_link_to_the_demos(): void
    {
        $this->get('/')->assertSee(route('site.demos'))->assertSee(__('web.nav.demos'));
        $business = Business::factory()->create();
        $owner = User::factory()->owner($business)->create();
        $this->actingAs($owner)->get(route('dashboard.plans.index'))->assertOk()
            ->assertSee('data-demo-open="loyalty"', false)->assertSee('data-demo-open="marketing"', false)
            ->assertSee(route('site.demos'))->assertSee(__('owner.live_demo'));
    }
}
