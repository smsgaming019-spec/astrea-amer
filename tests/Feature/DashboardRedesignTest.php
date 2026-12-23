<?php

namespace Tests\Feature;

use App\Models\ActivationRequest;
use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Permission;
use App\Models\User;
use App\Services\EntitlementService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Dashboard redesign (2026-12-19): owner bundles with demos, the three payment states,
 * Needs attention, business search and detail page.
 */
class DashboardRedesignTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->business = Business::factory()->create(['name_en' => 'Shine and Go', 'slug' => 'shine-and-go', 'currency' => 'USD']);
        $this->owner = User::factory()->owner($this->business)->create(['email' => 'owner@shine.test']);
    }

    private function loyalty(): Bundle
    {
        return Bundle::where('key', 'premium')->firstOrFail();
    }

    public function test_owner_bundles_show_state_and_actions_in_both_languages(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $this->owner->forceFill(['locale' => $locale])->save();
            app()->setLocale($locale);
            $this->actingAs($this->owner)->get(route('dashboard.plans.index'))->assertOk()
                ->assertSee(__('owner.plan_state.locked'))
                ->assertSee(__('owner.live_demo'))
                ->assertSee(__('owner.request_activation'))
                ->assertSee('data-demo-open="marketing"', false);
        }
    }

    public function test_staff_see_demo_but_cannot_request(): void
    {
        $staff = User::factory()->staff($this->business)->create();
        $staff->permissions()->sync(Permission::whereIn('key', ['page.edit'])->pluck('id'));
        $this->actingAs($staff)->get(route('dashboard.plans.index'))->assertOk()
            ->assertSee(__('owner.live_demo'))->assertSee(__('owner.ask_owner'))
            ->assertDontSee(route('dashboard.plans.request', $this->loyalty()));
    }

    public function test_embedded_demo_shows_one_panel_without_site_chrome_and_writes_nothing(): void
    {
        DB::enableQueryLog();
        $this->get('/demos?embed=loyalty')->assertOk()
            ->assertSee('data-demo="loyalty"', false)
            ->assertDontSee('data-demo="marketing"', false)
            ->assertDontSee('data-nav', false)
            ->assertSee('data-embed', false);
        $writes = collect(DB::getQueryLog())->filter(fn ($q) => preg_match('/^\s*(insert|update|delete)/i', $q['query']));
        $this->assertCount(0, $writes);
        // Unknown values fall back to the normal page.
        $this->get('/demos?embed=../../admin')->assertOk()->assertSee('data-demo="marketing"', false)->assertDontSee('data-embed', false);
    }

    public function test_owner_reports_payment_admin_verifies_and_only_approval_enables(): void
    {
        $bundle = $this->loyalty();
        $this->actingAs($this->owner)->post(route('dashboard.plans.request', $bundle), [
            'period' => 'monthly', 'payment_amount' => '25.50', 'payment_reference' => 'TRX-991', 'message' => 'Paid by transfer',
        ])->assertRedirect();

        $req = $this->platform(fn () => ActivationRequest::firstOrFail());
        $this->assertSame('25.50', $req->payment_amount);
        $this->assertSame('USD', $req->payment_currency);
        $this->assertSame('TRX-991', $req->payment_reference);
        $this->assertFalse($req->paymentVerified());

        // The owner cannot verify their own payment or reach any admin screen.
        $this->post(route('admin.requests.verify-payment', $req))->assertForbidden();
        $this->get('/admin')->assertForbidden();

        $admin = $this->signInAdmin();
        $this->get(route('admin.requests.show', $req))->assertOk()
            ->assertSee('TRX-991')->assertSee('25.50 USD')->assertSee(__('admin.mark_payment_verified'))->assertSee('owner@shine.test');
        $this->post(route('admin.requests.verify-payment', $req))->assertRedirect(route('admin.requests.show', $req));

        $req->refresh();
        $this->assertTrue($req->paymentVerified());
        $this->assertSame($admin->id, $req->payment_verified_by);
        $this->assertSame('pending', $req->status);
        $this->assertTrue(AuditLog::where('action', 'activation.payment_verified')->where('actor_user_id', $admin->id)->exists());
        // Verified is not enabled.
        $this->assertSame('locked', app(EntitlementService::class)->bundleStatuses($this->business)[$bundle->id]);

        $this->post(route('admin.requests.approve', $req), ['period' => 'monthly', 'starts_at' => now()->toDateString(), 'amount' => 25.5, 'currency' => 'USD'])->assertRedirect();
        $this->assertSame('approved', $req->refresh()->status);
        $this->assertSame('active', app(EntitlementService::class)->bundleStatuses($this->business->fresh())[$bundle->id]);

        $this->actingAs($this->owner)->get(route('dashboard.plans.index'))->assertSee(__('owner.plan_state.current'))->assertSee(__('owner.open_tools'));
    }

    public function test_overview_puts_needs_attention_first_with_links_and_empty_states(): void
    {
        $this->signInAdmin();
        $this->get('/admin')->assertOk()->assertSeeInOrder([__('overview.action_title'), __('overview.analytics_title')])
            ->assertSee(__('admin.no_pending_requests'))->assertSee(__('overview.action_none'));

        $req = $this->platform(function () {
            $r = new ActivationRequest(['bundle_id' => $this->loyalty()->id]);
            $r->forceFill(['business_id' => $this->business->id, 'status' => 'pending'])->save();

            return $r;
        });
        $this->get('/admin')->assertSee('Shine and Go')->assertSee(route('admin.requests.show', $req))->assertSee(__('admin.pay.none'));
    }

    public function test_business_search_by_name_owner_email_slug_and_bundle_filter(): void
    {
        $other = Business::factory()->create(['name_en' => 'Blue Salon', 'slug' => 'blue-salon']);
        $this->signInAdmin();

        $this->get('/admin/businesses?q=owner@shine')->assertSee('Shine and Go')->assertDontSee('Blue Salon');
        $this->get('/admin/businesses?q=blue-sal')->assertSee('Blue Salon')->assertDontSee('Shine and Go');
        $this->get('/admin/businesses?q=Shine')->assertSee('Shine and Go');
        $this->get('/admin/businesses?bundle='.$this->loyalty()->id)->assertDontSee('Shine and Go')->assertSee(__('admin.no_results'));
        $this->get('/admin/businesses?sub=none')->assertSee('Shine and Go')->assertSee('Blue Salon');
        $this->get('/admin/businesses?q=%25')->assertOk()->assertDontSee('Shine and Go');
    }

    public function test_business_detail_has_all_sections_and_link_actions(): void
    {
        $this->signInAdmin();
        $url = route('page.show', 'shine-and-go');
        $this->get(route('admin.businesses.show', $this->business))->assertOk()
            ->assertSee($url)->assertSee('data-copy="'.$url.'"', false)
            ->assertSee(__('admin.open_public_page'))
            ->assertSee(__('admin.sec_people'))->assertSee(__('admin.sec_page'))->assertSee(__('admin.sec_cards'))
            ->assertSee(__('admin.sec_bundles'))->assertSee(__('admin.sec_billing'))->assertSee(__('admin.sec_activity'))
            ->assertSee('owner@shine.test')
            ->assertSee(route('admin.businesses.dashboard-preview', $this->business));
        $this->assertSame('shine-and-go', $this->business->fresh()->slug);
    }
    public function test_every_demo_has_a_self_playing_tour_in_both_languages(): void
    {
        foreach (['', '?lang=ar'] as $q) {
            $html = $this->get('/demos'.$q)->assertOk()->getContent();
            foreach (['essential', 'loyalty', 'marketing', 'engagement'] as $key) {
                $this->assertStringContainsString('data-tour="'.$key.'"', $html);
                $this->assertStringContainsString('data-tour-start="'.$key.'"', $html);
            }
        }
        foreach (['en', 'ar'] as $locale) {
            $js = __('webjs', [], $locale);
            foreach (['tour.s.1', 'tour.s.5', 'tour.l.1', 'tour.l.8', 'tour.l.8none', 'tour.k.5', 'tour.e.6', 'tour.end', 'tour.step', 'tour.pause', 'tour.resume'] as $k) {
                $this->assertArrayHasKey($k, $js, "$locale $k");
            }
        }
        $this->assertNotSame(__('webjs', [], 'en')['tour.l.1'], __('webjs', [], 'ar')['tour.l.1']);
        // The owner's "Watch how it works" opens the same isolated demo with the tour on.
        $this->actingAs($this->owner)->get(route('dashboard.plans.index'))->assertSee('data-demo-tour="1"', false)->assertSee(__('owner.live_demo'));
        $this->get('/demos?embed=engagement&tour=1')->assertOk()->assertSee('data-tour="engagement"', false)->assertDontSee('data-tour="loyalty"', false);
    }
    public function test_tours_show_on_dashboards_for_enabled_bundles_too(): void
    {
        $this->signInAdmin();
        $bundle = $this->loyalty();
        app(\App\Services\SubscriptionService::class)->create($this->business, $bundle, ['amount' => 10, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDay(), 'expires_at' => null, 'grace_days' => 3, 'notes' => null], auth()->user());
        $this->get(route('admin.bundles.index'))->assertOk()->assertSee('data-demo-tour="1"', false)->assertSee('data-demo-dialog', false);

        $this->actingAs($this->owner)->get(route('dashboard.plans.index'))->assertOk()
            ->assertSee(__('owner.plan_state.current'))->assertSee('data-demo-open="loyalty"', false)->assertSee(__('owner.live_demo'));
        $this->get(route('dashboard.home'))->assertOk()->assertSee(__('owner.how_bundles'))->assertSee('data-demo-open="marketing"', false);
    }
}
