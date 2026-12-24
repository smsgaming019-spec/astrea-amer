<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Business;
use App\Models\User;
use App\Services\PageService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Phase 7 QA: every screen without route parameters is opened by each role, in English and Arabic.
 * Each must answer 200 (or redirect for its own reasons), never 500, and keep roles apart.
 */
class QaCrawlTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['slug' => 'qa-business', 'timezone' => 'Asia/Beirut', 'currency' => 'USD']);
        $this->owner = User::factory()->owner($this->business)->create();

        $pages = app(PageService::class);
        $this->platform(fn () => $pages->publish($pages->ensure($this->business, $admin), $admin));
        // Premium includes every tool.
        $bundle = $this->platform(fn () => Bundle::where('key', 'premium')->first());
        app(SubscriptionService::class)->create($this->business, $bundle, ['period' => 'monthly', 'amount' => 25, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonths(2), 'grace_days' => 3], $admin);
    }

    /** @return list<string> GET urls of named routes with this prefix and no required parameters */
    private function urls(string $prefix): array
    {
        $skip = [
            'admin.businesses.analytics.csv', 'admin.nfc.export', // downloads, covered elsewhere
            'dashboard.analytics.csv', 'dashboard.cards.qr',
            'dashboard.website.bcard.test', // redirects to the business card screen (BusinessCardTest)
            'dashboard.bundles.index', // old address, redirects to the plans page
        ];

        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $r) => in_array('GET', $r->methods(), true) && str_starts_with((string) $r->getName(), $prefix))
            ->reject(fn (Route $r) => in_array($r->getName(), $skip, true) || preg_match('/\{[a-z_]+\}/i', $r->uri()))
            ->map(fn (Route $r) => '/'.ltrim($r->uri(), '/'))
            ->unique()->values()->all();
    }

    private function crawl(array $urls, array $allowed = [200]): void
    {
        $this->assertNotEmpty($urls);
        foreach ($urls as $url) {
            foreach (['en', 'ar'] as $lang) {
                $response = $this->withSession(['locale' => $lang])->get($url.(str_contains($url, '?') ? '&' : '?').'lang='.$lang);
                $this->assertContains($response->status(), $allowed, "$url ($lang) answered {$response->status()}");
            }
        }
    }

    public function test_super_admin_screens_all_open(): void
    {
        $this->actingAs(User::factory()->superAdmin()->withTwoFactor()->create());
        $this->crawl($this->urls('admin.'));
    }

    public function test_owner_screens_all_open_with_every_bundle(): void
    {
        $this->actingAs($this->owner);
        $this->crawl($this->urls('dashboard.'));
    }

    public function test_staff_without_permissions_never_sees_a_server_error(): void
    {
        $this->actingAs(User::factory()->staff($this->business)->create());
        $this->crawl($this->urls('dashboard.'), [200, 302, 403]);
        $this->crawl($this->urls('admin.'), [403]);
    }

    public function test_owner_never_reaches_admin(): void
    {
        $this->actingAs($this->owner);
        $this->crawl($this->urls('admin.'), [403]);
    }

    public function test_public_site_and_business_page_open_for_visitors(): void
    {
        $this->crawl([...$this->urls('site.'), '/', '/qa-business', '/login', '/forgot-password'], [200, 301, 302]);
        $this->get('/demos')->assertOk();
        $this->get('/qa-business')->assertOk();
        $this->crawl($this->urls('dashboard.'), [302]);
    }
}
