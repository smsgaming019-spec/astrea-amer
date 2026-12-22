<?php

namespace Tests\Feature\Admin;

use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\PageVisit;
use App\Models\Permission;
use App\Models\User;
use App\Services\Admin\OverviewService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Super Admin Overview (unified brief part 5): real numbers only, demo businesses left out,
 * every metric links to its filtered list, period comparison, business table filters,
 * activity tabs, and the owner home plan card.
 */
class OverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = $this->signInAdmin();
    }

    private function plan(string $key): Bundle
    {
        return Bundle::where('key', $key)->firstOrFail();
    }

    private function subscribe(Business $b, string $plan, $expires): void
    {
        app(SubscriptionService::class)->create($b, $this->plan($plan), [
            'amount' => 15, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDays(20), 'expires_at' => $expires, 'grace_days' => 3,
        ], $this->admin);
    }

    private function paidInvoice(Business $b, float $total, $paidAt, string $currency = 'USD'): void
    {
        $this->platform(fn () => (new Invoice)->forceFill([
            'business_id' => $b->id, 'number' => 'T-'.uniqid(), 'issue_date' => $paidAt, 'subtotal' => $total, 'total' => $total,
            'currency' => $currency, 'status' => 'paid', 'paid_at' => $paidAt,
        ])->save());
    }

    private function visit(Business $b, string $source, $at): void
    {
        $this->platform(fn () => (new PageVisit)->forceFill([
            'business_id' => $b->id, 'source' => $source, 'visited_at' => $at, 'local_date' => $at->toDateString(),
            'ip_hash' => str_repeat('a', 64), 'device_hash' => str_repeat('b', 64),
        ])->save());
    }

    public function test_key_numbers_come_from_real_records_and_leave_demo_out(): void
    {
        $a = Business::factory()->create(['name_en' => 'Alpha Salon']);
        $b = Business::factory()->create(['name_en' => 'Beta Car Care', 'status' => 'suspended']);
        $demo = Business::factory()->create(['name_en' => 'Demo Place', 'is_demo' => true]);

        $this->subscribe($a, 'growth', now()->addDays(40));
        $this->paidInvoice($a, 15, now());
        $this->paidInvoice($demo, 999, now());
        $this->visit($a, 'nfc', now());
        $this->visit($a, 'nfc', now());
        $this->visit($a, 'qr', now());
        $this->visit($demo, 'nfc', now());

        $k = $this->platform(fn () => app(OverviewService::class)->kpis());
        $this->assertSame(2, $k['businesses']);
        $this->assertSame(1, $k['active']);
        $this->assertSame(1, $k['inactive']);
        $this->assertSame(['USD' => 15.0], $k['revenue_month']);
        $this->assertSame(1, $k['subscriptions']);
        $this->assertSame(2, $k['nfc']);
        $this->assertSame(1, $k['qr']);

        $this->get(route('admin.home'))->assertOk()
            ->assertSeeInOrder([__('overview.businesses'), __('overview.action_title'), __('overview.analytics_title'), __('overview.biz_title'), __('overview.activity_title')])
            ->assertSee('Alpha Salon')->assertDontSee('Demo Place')
            // Every headline number opens its filtered list.
            ->assertSee(route('admin.businesses.index'), false)
            ->assertSee(route('admin.websites.index', ['status' => 'live']), false)
            ->assertSee(route('admin.invoices.index', ['status' => 'paid']), false)
            ->assertSee(route('admin.subscriptions.index', ['status' => 'active']), false)
            ->assertSee(route('admin.subscriptions.index', ['filter' => 'expiring']), false)
            ->assertSee(route('admin.subscriptions.index', ['status' => 'expired']), false)
            ->assertSee(route('admin.invoices.index', ['filter' => 'overdue']), false)
            ->assertSee(route('admin.requests.index', ['status' => 'pending']), false);
    }

    public function test_action_required_lists_expiring_and_overdue(): void
    {
        $a = Business::factory()->create(['name_en' => 'Soon Ending']);
        $this->subscribe($a, 'essential', now()->addDays(3));
        $this->platform(fn () => (new Invoice)->forceFill([
            'business_id' => $a->id, 'number' => 'OVD-1', 'issue_date' => now()->subDays(20), 'due_date' => now()->subDays(5),
            'subtotal' => 10, 'total' => 10, 'currency' => 'USD', 'status' => 'issued', 'issued_at' => now()->subDays(20),
        ])->save());

        $act = $this->platform(fn () => app(OverviewService::class)->actions($this->admin));
        $this->assertCount(1, $act['expiring']);
        $this->assertCount(1, $act['overdue']);

        $this->get(route('admin.home'))->assertSee('Soon Ending')->assertSee('OVD-1')->assertSee(__('overview.payment.overdue'));
    }

    public function test_trends_compare_with_the_previous_period(): void
    {
        $a = Business::factory()->create();
        $this->paidInvoice($a, 30, now()->subDays(5));
        $this->paidInvoice($a, 20, now()->subDays(40)); // previous 30-day window
        $this->paidInvoice($a, 40, now()->subDays(2), 'EUR'); // other currency: listed, never added
        $this->visit($a, 'qr', now()->subDays(3));

        $an = $this->platform(fn () => app(OverviewService::class)->analytics(\Carbon\CarbonImmutable::today()->subDays(29), \Carbon\CarbonImmutable::today()));
        $this->assertFalse($an['monthly']);
        $this->assertCount(30, $an['buckets']);
        $this->assertSame('USD', $an['currency']);
        $this->assertEquals(30, $an['totals']['revenue']['now']);
        $this->assertEquals(20, $an['totals']['revenue']['before']);
        $this->assertSame(50.0, $an['totals']['revenue']['change']);
        $this->assertSame(1, $an['totals']['qr']['now']);
        $this->assertNull($an['totals']['qr']['change']); // nothing before → no fake percentage
        $this->assertEquals(40, $an['other_currencies']['EUR']);

        $this->get(route('admin.home', ['range' => '30d']))->assertOk()->assertSee('+50.0%');
        $this->get(route('admin.home', ['from' => '2026-01-01', 'to' => '2026-12-31']))->assertOk();
        $this->get(route('admin.home', ['from' => '2026-12-31', 'to' => '2026-01-01']))->assertSessionHasErrors('to');
    }

    public function test_business_table_searches_and_filters_by_plan_and_status(): void
    {
        $a = Business::factory()->create(['name_en' => 'Alpha Salon']);
        $b = Business::factory()->create(['name_en' => 'Beta Car Care']);
        User::factory()->owner($b)->create(['email' => 'beta-owner@example.test']);
        $this->subscribe($a, 'premium', now()->addDays(30));

        $this->get(route('admin.home', ['plan' => 'premium']))->assertSee('Alpha Salon')->assertDontSee('Beta Car Care');
        $this->get(route('admin.home', ['plan' => 'none']))->assertSee('Beta Car Care')->assertDontSee('Alpha Salon');
        $this->get(route('admin.home', ['q' => 'beta-owner']))->assertSee('Beta Car Care')->assertDontSee('Alpha Salon');
        $this->get(route('admin.home', ['status' => 'suspended']))->assertSee(__('overview.no_results'));
        $this->get(route('admin.home', ['q' => "%' OR 1=1 --"]))->assertOk()->assertSee(__('overview.no_results'));
    }

    public function test_activity_tabs_filter_audit_entries(): void
    {
        $a = Business::factory()->create(['name_en' => 'Alpha Salon']);
        app(\App\Services\AuditLogger::class)->log('business.created', $a, actor: $this->admin, businessId: $a->id);
        app(\App\Services\AuditLogger::class)->log('page.published', $a, actor: $this->admin, businessId: $a->id);

        // Actions are shown in plain words (owner walk-through 2026-12-23), not as technical keys.
        $this->get(route('admin.home', ['tab' => 'businesses']))->assertSee('New business</span>', false)->assertDontSee('Website published')->assertDontSee('business.created');
        $this->get(route('admin.home', ['tab' => 'websites']))->assertSee('Website published')->assertDontSee('New business</span>', false);
        $this->get(route('admin.home', ['tab' => 'nope']))->assertSessionHasErrors('tab');
    }

    public function test_overview_renders_in_arabic(): void
    {
        $this->admin->forceFill(['locale' => 'ar'])->save();
        $this->get(route('admin.home'))->assertOk()->assertSee('dir="rtl"', false)->assertSee(__('overview.action_title', [], 'ar'));
    }

    public function test_owner_and_staff_cannot_open_the_overview(): void
    {
        $b = Business::factory()->create();
        $this->actingAs(User::factory()->owner($b)->create())->get(route('admin.home'))->assertForbidden();
        $this->actingAs(User::factory()->staff($b)->create())->get(route('admin.home'))->assertForbidden();
    }

    public function test_owner_home_shows_plan_renewal_and_edit_website(): void
    {
        $b = Business::factory()->create();
        $owner = User::factory()->owner($b)->create();
        $this->actingAs($owner)->get(route('dashboard.home'))->assertOk()
            ->assertSee(__('owner.no_plan_yet'))->assertSee(route('dashboard.website.edit'), false)->assertSee(route('dashboard.plans.index'), false);

        $this->subscribe($b, 'growth', now()->addDays(25));
        $this->actingAs($owner)->get(route('dashboard.home'))
            ->assertSee($this->plan('growth')->label)
            ->assertSee(__('owner.plan_renews', ['date' => fmt_date(now()->addDays(25), tz: $b->timezone)]))
            ->assertSee(__('owner.edit_website'));

        // Staff: the button follows the website permission, the plan follows the billing permission.
        $editor = User::factory()->staff($b)->create();
        $editor->permissions()->sync(Permission::where('key', 'page.edit')->pluck('id'));
        $this->actingAs($editor)->get(route('dashboard.home'))->assertOk()->assertSee('data-home-edit-website', false)->assertDontSee(__('owner.your_plan'));
        $marketer = User::factory()->staff($b)->create();
        $marketer->permissions()->sync(Permission::where('key', 'offers.manage')->pluck('id'));
        $this->actingAs($marketer)->get(route('dashboard.home'))->assertOk()->assertDontSee('data-home-edit-website', false)->assertDontSee('home-plan-h', false);
    }
}
