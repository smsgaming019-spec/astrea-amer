<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\User;
use App\Services\ActivationService;
use App\Services\InvoiceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationsActivitySearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = $this->signInAdmin();
        $this->business = Business::factory()->create(['name_en' => 'Velvet Salon', 'slug' => 'velvet-salon']);
    }

    public function test_activation_notification_is_listed_and_can_be_marked_read(): void
    {
        $owner = User::factory()->owner($this->business)->create();
        app(ActivationService::class)->request($this->business, Bundle::first(), $owner, null);

        $this->get('/admin/notifications')->assertOk()->assertSee(__('admin.n_activation', ['business' => 'Velvet Salon', 'bundle' => Bundle::first()->name_en]));
        $id = $this->admin->unreadNotifications()->first()->id;

        $this->post("/admin/notifications/{$id}/read")->assertRedirect();
        $this->assertSame(0, $this->admin->unreadNotifications()->count());
    }

    public function test_mark_all_read(): void
    {
        $owner = User::factory()->owner($this->business)->create();
        app(ActivationService::class)->request($this->business, Bundle::where('key', 'premium')->first(), $owner, null);
        // One request at a time per business: a second business sends the second one.
        $other = Business::factory()->create();
        app(ActivationService::class)->request($other, Bundle::where('key', 'growth')->first(), User::factory()->owner($other)->create(), null);

        $this->get('/admin/notifications?show=unread')->assertSee(__('admin.mark_all_read'));
        $this->post('/admin/notifications/read-all')->assertSessionHas('success');
        $this->assertSame(0, $this->admin->unreadNotifications()->count());
    }

    public function test_cannot_read_another_users_notification(): void
    {
        $other = User::factory()->superAdmin()->withTwoFactor()->create();
        $owner = User::factory()->owner($this->business)->create();
        app(ActivationService::class)->request($this->business, Bundle::first(), $owner, null);
        $otherId = $other->notifications()->first()->id;

        $this->post("/admin/notifications/{$otherId}/read")->assertNotFound();
        $this->assertNull($other->notifications()->first()->read_at);
    }

    public function test_activity_log_filters_by_action_business_and_date(): void
    {
        $this->post("/admin/businesses/{$this->business->id}/suspend", ['reason' => 'Test reason']);
        $other = Business::factory()->create(['name_en' => 'Other Place']);
        app(\App\Services\AuditLogger::class)->log('business.status_changed', $other, actor: $this->admin);

        $this->get('/admin/activity?action=business.status_changed&business='.$this->business->id)
            ->assertOk()->assertSee('Test reason')->assertViewHas('logs', fn ($logs) => $logs->total() === 1);
        $this->get('/admin/activity?from='.now()->addDay()->toDateString())->assertSee(__('admin.no_activity'));
        $this->get('/admin/activity?from=not-a-date')->assertSessionHasErrors('from');
    }

    public function test_audit_log_cannot_be_changed(): void
    {
        $log = AuditLog::create(['action' => 'x.test']);

        $this->expectException(\LogicException::class);
        $log->update(['action' => 'changed']);
    }

    public function test_global_search_finds_businesses_people_and_invoices(): void
    {
        $owner = User::factory()->owner($this->business)->create(['name' => 'Nour Haddad', 'email' => 'nour@example.com']);
        $invoice = app(InvoiceService::class)->createDraft($this->business, ['currency' => 'USD', 'items' => [['description' => 'x', 'quantity' => 1, 'unit_price' => 1]]], $this->admin);
        $issued = app(InvoiceService::class)->issue($invoice, $this->admin);

        $this->get('/admin/search?q=velvet')->assertSee('Velvet Salon');
        $this->get('/admin/search?q=nour@')->assertSee('Nour Haddad');
        $this->get('/admin/search?q='.$issued->number)->assertSee($issued->number);
        $this->get('/admin/search?q=v')->assertSee(__('admin.search_hint_title'));
        $this->get('/admin/search?q=%25%25')->assertSee(__('admin.no_results_for', ['q' => '%%']))->assertDontSee('Velvet Salon');
    }
}
