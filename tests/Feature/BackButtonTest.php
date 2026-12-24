<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Owner request 2026-12-24: a small Back button on every page. Where it leads without JavaScript is checked here. */
class BackButtonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function back(string $url): ?string
    {
        $html = $this->get($url)->assertOk()->getContent();

        return preg_match('/<a href="([^"]*)"[^>]*data-back>/', $html, $m) ? html_entity_decode($m[1]) : null;
    }

    public function test_admin_pages_lead_to_the_screen_above_them(): void
    {
        $b = Business::factory()->create();
        $this->actingAs(User::factory()->superAdmin()->withTwoFactor()->create());
        $this->assertNull($this->back(route('admin.home')));
        $this->assertSame(route('admin.home'), $this->back(route('admin.businesses.index')));
        $this->assertSame(route('admin.businesses.index'), $this->back(route('admin.businesses.show', $b)));
        $this->assertSame(route('admin.websites.edit', $b), $this->back(route('admin.websites.card.edit', $b)));
        $this->assertSame(route('admin.websites.index'), $this->back(route('admin.websites.edit', $b)));
    }

    public function test_owner_pages_never_lead_out_of_the_dashboard(): void
    {
        $b = Business::factory()->create();
        app(\App\Services\SubscriptionService::class)->create($b, $this->platform(fn () => \App\Models\Bundle::where('key', 'essential')->first()), ['period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], User::factory()->superAdmin()->create());
        $this->actingAs(User::factory()->owner($b)->create());
        $this->assertNull($this->back(route('dashboard.home')));
        $this->assertSame(route('dashboard.home'), $this->back(route('dashboard.website.edit')));
        $this->assertSame(route('dashboard.website.edit'), $this->back(route('dashboard.website.menu.index')));
        $this->assertSame(route('dashboard.staff.index'), $this->back(route('dashboard.staff.create')));
    }

    public function test_website_and_sign_in_pages(): void
    {
        $this->assertNull($this->back(route('site.home')));
        $this->assertSame(route('site.home').'?lang=ar', $this->back(route('site.faq').'?lang=ar'));
        $this->assertSame(rtrim(route('site.home'), '/'), rtrim($this->back(route('login')), '/'));
        $this->assertSame(route('login'), $this->back(route('password.request')));
    }
}
