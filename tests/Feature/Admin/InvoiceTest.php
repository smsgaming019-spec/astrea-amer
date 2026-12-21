<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->signInAdmin();
        $this->business = Business::factory()->create();
    }

    private function draft(array $over = []): Invoice
    {
        $this->post('/admin/invoices', array_merge([
            'business_id' => $this->business->id, 'currency' => 'usd', 'tax' => '1.50', 'due_date' => now()->addWeek()->toDateString(),
            'items' => [
                ['description' => 'Loyalty, 1 month', 'quantity' => '1', 'unit_price' => '20'],
                ['description' => 'NFC card', 'quantity' => '2', 'unit_price' => '4.25', 'total' => '9999'],
                ['description' => '', 'quantity' => '1', 'unit_price' => ''],
            ],
        ], $over))->assertSessionHasNoErrors();

        return $this->platform(fn () => Invoice::with('items')->latest('id')->firstOrFail());
    }

    public function test_draft_totals_are_computed_on_the_server(): void
    {
        $invoice = $this->draft();

        $this->assertSame('draft', $invoice->status);
        $this->assertNull($invoice->number);
        $this->assertSame('28.50', $invoice->subtotal);
        $this->assertSame('30.00', $invoice->total);
        $this->assertSame('USD', $invoice->currency);
        $this->assertCount(2, $invoice->items);
    }

    public function test_invoice_requires_at_least_one_item(): void
    {
        $this->post('/admin/invoices', ['business_id' => $this->business->id, 'currency' => 'USD', 'items' => [['description' => '', 'unit_price' => '']]])
            ->assertSessionHasErrors('items');
    }

    public function test_draft_can_be_edited_but_issued_cannot(): void
    {
        $invoice = $this->draft();

        $this->put("/admin/invoices/{$invoice->id}", ['currency' => 'USD', 'items' => [['description' => 'Changed', 'quantity' => '3', 'unit_price' => '10']]])
            ->assertRedirect("/admin/invoices/{$invoice->id}");
        $this->assertSame('30.00', $invoice->fresh()->total);

        $this->post("/admin/invoices/{$invoice->id}/issue")->assertSessionHas('success');
        $this->get("/admin/invoices/{$invoice->id}/edit")->assertRedirect("/admin/invoices/{$invoice->id}");
        $this->put("/admin/invoices/{$invoice->id}", ['currency' => 'USD', 'items' => [['description' => 'Hack', 'quantity' => '1', 'unit_price' => '1']]])
            ->assertSessionHasErrors('status');
        $this->assertSame('30.00', $invoice->fresh()->total);
    }

    public function test_issued_invoices_get_sequential_numbers(): void
    {
        $a = $this->draft();
        $b = $this->draft();
        $this->post("/admin/invoices/{$b->id}/issue");
        $this->post("/admin/invoices/{$a->id}/issue");
        $this->post("/admin/invoices/{$a->id}/issue")->assertSessionHasErrors('status');

        $year = now()->format('Y');
        $this->assertSame("INV-$year-0001", $b->fresh()->number);
        $this->assertSame("INV-$year-0002", $a->fresh()->number);
    }

    public function test_payment_is_confirmed_manually_only_for_issued_invoices(): void
    {
        $invoice = $this->draft();
        $payment = ['payment_method' => 'bank_transfer', 'payment_reference' => 'TX-1', 'paid_at' => now()->subHour()->format('Y-m-d\TH:i')];

        $this->post("/admin/invoices/{$invoice->id}/pay", $payment)->assertSessionHasErrors('status');
        $this->post("/admin/invoices/{$invoice->id}/issue");
        $this->post("/admin/invoices/{$invoice->id}/pay", ['payment_method' => 'paypal', 'paid_at' => now()->addDay()->format('Y-m-d\TH:i')])->assertSessionHasErrors(['payment_method', 'paid_at']);
        $this->post("/admin/invoices/{$invoice->id}/pay", $payment)->assertSessionHas('success');

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('TX-1', $invoice->payment_reference);
        $this->assertNotNull($invoice->confirmed_by);
        $this->assertTrue(AuditLog::where('action', 'invoice.paid')->exists());

        $this->post("/admin/invoices/{$invoice->id}/void", ['reason' => 'Mistake'])->assertSessionHasErrors('status');
    }

    public function test_void_requires_reason_and_keeps_record(): void
    {
        $invoice = $this->draft();

        $this->post("/admin/invoices/{$invoice->id}/void", [])->assertSessionHasErrors('reason');
        $this->post("/admin/invoices/{$invoice->id}/void", ['reason' => 'Duplicate'])->assertSessionHas('success');

        $this->assertSame('void', $invoice->fresh()->status);
        $this->assertSame('Duplicate', $invoice->fresh()->void_reason);
    }

    public function test_subscription_of_another_business_cannot_be_attached(): void
    {
        $other = Business::factory()->create();
        $sub = app(SubscriptionService::class)->create($other, Bundle::first(), ['amount' => 1, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now(), 'expires_at' => null, 'grace_days' => 0], \App\Models\User::first());

        $this->post('/admin/invoices', ['business_id' => $this->business->id, 'subscription_id' => $sub->id, 'currency' => 'USD', 'items' => [['description' => 'x', 'quantity' => 1, 'unit_price' => 1]]])
            ->assertSessionHasErrors('subscription_id');
    }

    public function test_overdue_filter(): void
    {
        $invoice = $this->draft(['due_date' => now()->addDay()->toDateString()]);
        $this->post("/admin/invoices/{$invoice->id}/issue");
        $this->travel(3)->days();

        $this->get('/admin/invoices?filter=overdue')->assertSee($invoice->fresh()->number)->assertSee(__('admin.overdue'));
        $this->get('/admin')->assertSee(__('overview.act_overdue'))->assertSee($invoice->fresh()->number)->assertSee(route('admin.invoices.show', $invoice), false);
    }
}
