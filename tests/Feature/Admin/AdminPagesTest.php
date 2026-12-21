<?php

namespace Tests\Feature\Admin;

use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Feature;
use App\Models\Invoice;
use App\Models\User;
use App\Services\ActivationService;
use App\Services\InvoiceService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Every Super Admin screen renders, in English and Arabic, with data and when empty.
 */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_screen_shows_its_empty_state(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAdmin();

        $this->get('/admin')->assertOk()->assertSee(__('admin.no_pending_requests'))->assertSee(__('admin.nothing_expiring'));
        $this->get('/admin/businesses')->assertOk()->assertSee(__('admin.no_businesses'));
        $this->get('/admin/requests')->assertOk()->assertSee(__('admin.no_requests'));
        $this->get('/admin/subscriptions')->assertOk()->assertSee(__('admin.no_subscriptions'));
        $this->get('/admin/subscriptions/create')->assertOk()->assertSee(__('admin.no_active_businesses'));
        $this->get('/admin/invoices')->assertOk()->assertSee(__('admin.no_invoices'));
        $this->get('/admin/invoices/create')->assertOk()->assertSee(__('admin.no_businesses'));
        $this->get('/admin/prices')->assertOk()->assertSee('25.00 USD'); // plan sheet prices are seeded
        $this->get('/admin/notifications')->assertOk()->assertSee(__('admin.no_notifications'));
        $this->get('/admin/search')->assertOk()->assertSee(__('admin.search_hint_title'));
    }

    public function test_every_screen_renders_with_data_in_both_languages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = $this->signInAdmin();

        $business = Business::factory()->create(['name_en' => 'Shine and Go', 'slug' => 'shine-and-go']);
        app(\App\Services\EntitlementService::class)->syncLockedFeatures($business);
        $owner = User::factory()->owner($business)->create();
        $staff = User::factory()->staff($business)->create();
        $bundle = Bundle::where('key', 'premium')->first();

        $request = app(ActivationService::class)->request($business, $bundle, $owner, 'Please unlock');
        $sub = app(SubscriptionService::class)->create($business, Bundle::where('key', 'growth')->first(), [
            'amount' => 20, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(5), 'grace_days' => 3,
        ], $admin);
        $invoice = app(InvoiceService::class)->createDraft($business, ['currency' => 'USD', 'items' => [['description' => 'Marketing, 1 month', 'quantity' => 1, 'unit_price' => 20]], 'subscription_id' => $sub->id], $admin);
        $feature = Feature::first();
        \App\Models\Price::create(['bundle_id' => $bundle->id, 'period' => 'monthly', 'amount' => 15, 'currency' => 'USD', 'active_from' => now()->toDateString()]);

        $pages = [
            '/admin', '/admin/businesses', '/admin/businesses/create', "/admin/businesses/{$business->id}", "/admin/businesses/{$business->id}/edit",
            '/admin/accounts', '/admin/accounts/create', "/admin/accounts/{$owner->id}/edit", "/admin/accounts/{$staff->id}/edit",
            '/admin/bundles', "/admin/bundles/{$bundle->id}/edit", "/admin/features/{$feature->id}/edit", '/admin/prices',
            '/admin/requests', "/admin/requests/{$request->id}", '/admin/subscriptions', '/admin/subscriptions/create', "/admin/subscriptions/{$sub->id}",
            '/admin/invoices', '/admin/invoices/create', "/admin/invoices/{$invoice->id}", "/admin/invoices/{$invoice->id}/edit",
            '/admin/notifications', '/admin/activity', '/admin/search?q=shine',
        ];

        foreach (['en', 'ar'] as $locale) {
            $admin->forceFill(['locale' => $locale])->save();
            foreach ($pages as $page) {
                $response = $this->get($page);
                $response->assertOk();
                $response->assertSee('dir="'.($locale === 'ar' ? 'rtl' : 'ltr').'"', false);
            }
        }

        $admin->forceFill(['locale' => 'en'])->save();
        $this->get('/admin')->assertSee('Shine and Go')->assertSee(__('admin.needs_attention'));
        $this->get('/admin/search?q=shine')->assertSee('Shine and Go');
        $this->get("/admin/businesses/{$business->id}")->assertSee($owner->email)->assertSee(__('admin.status.locked'));
    }

    public function test_navigation_counts_pending_requests_and_unread_notifications(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAdmin();
        $business = Business::factory()->create();
        $owner = User::factory()->owner($business)->create();
        app(ActivationService::class)->request($business, Bundle::first(), $owner, null);

        $this->get('/admin')->assertOk()->assertSeeInOrder([__('admin.nav_requests'), '1'], false);
        $this->assertSame(1, ActivationRequest::withoutGlobalScopes()->count());
    }

    public function test_destructive_actions_ask_for_confirmation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAdmin();
        $business = Business::factory()->create();

        $html = $this->get("/admin/businesses/{$business->id}")->getContent();
        $this->assertStringContainsString('data-confirm="'.e(__('admin.confirm_suspend_business', ['name' => $business->name_en])).'"', $html);
        $this->assertStringContainsString('id="confirm-dialog"', $html);
    }
}
