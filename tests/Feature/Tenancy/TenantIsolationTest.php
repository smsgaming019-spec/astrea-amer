<?php

namespace Tests\Feature\Tenancy;

use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantViolation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Business $a;

    private Business $b;

    private Invoice $invoiceA;

    private Invoice $invoiceB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->a = Business::factory()->create();
        $this->b = Business::factory()->create();

        [$this->invoiceA, $this->invoiceB] = $this->tenant()->asPlatform(function () {
            $ia = Invoice::factory()->create(['business_id' => $this->a->id]);
            $ib = Invoice::factory()->create(['business_id' => $this->b->id]);
            $ia->items()->create(['description' => 'A item', 'unit_price' => 1, 'total' => 1]);
            $ib->items()->create(['description' => 'B item', 'unit_price' => 1, 'total' => 1]);
            ActivationRequest::factory()->create(['business_id' => $this->a->id]);
            ActivationRequest::factory()->create(['business_id' => $this->b->id]);

            return [$ia, $ib];
        });

        // A test-only route that uses normal route-model binding inside the dashboard area.
        Route::middleware(['web', 'auth', 'role:owner,staff'])
            ->get('/_test/invoices/{invoice}', fn (Invoice $invoice) => $invoice->number);
    }

    private function tenant(): TenantContext
    {
        return app(TenantContext::class);
    }

    public function test_queries_only_return_the_current_business_rows(): void
    {
        $this->tenant()->forBusiness($this->a->id, function () {
            $this->assertSame([$this->invoiceA->id], Invoice::pluck('id')->all());
            $this->assertNull(Invoice::find($this->invoiceB->id));
            $this->assertSame(1, ActivationRequest::count());
            $this->assertSame(['A item'], InvoiceItem::pluck('description')->all());
        });
    }

    public function test_no_tenant_context_returns_nothing(): void
    {
        $this->tenant()->clear();

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, ActivationRequest::count());
        $this->assertSame(0, InvoiceItem::count());
    }

    public function test_platform_mode_sees_all_businesses(): void
    {
        $this->tenant()->asPlatform(fn () => $this->assertSame(2, Invoice::count()));
    }

    public function test_creating_sets_business_automatically(): void
    {
        $bundle = Bundle::factory()->create();

        $request = $this->tenant()->forBusiness($this->a->id, fn () => ActivationRequest::create(['bundle_id' => $bundle->id]));

        $this->assertSame($this->a->id, $request->business_id);
    }

    public function test_cannot_create_rows_for_another_business(): void
    {
        $this->expectException(TenantViolation::class);

        $this->tenant()->forBusiness($this->a->id, fn () => Invoice::factory()->create(['business_id' => $this->b->id]));
    }

    public function test_cannot_create_rows_without_tenant(): void
    {
        $this->expectException(TenantViolation::class);
        $this->tenant()->clear();

        Invoice::factory()->create(['business_id' => $this->a->id]);
    }

    public function test_cannot_move_a_row_to_another_business(): void
    {
        $this->expectException(TenantViolation::class);

        $this->tenant()->forBusiness($this->a->id, function () {
            $invoice = Invoice::first();
            $invoice->business_id = $this->b->id;
            $invoice->save();
        });
    }

    public function test_bulk_update_cannot_touch_other_business(): void
    {
        $this->tenant()->forBusiness($this->a->id, fn () => Invoice::query()->update(['notes' => 'changed']));

        $this->tenant()->asPlatform(function () {
            $this->assertSame('changed', Invoice::find($this->invoiceA->id)->notes);
            $this->assertNull(Invoice::find($this->invoiceB->id)->notes);
        });
    }

    public function test_owner_gets_404_for_other_business_record_over_http(): void
    {
        $owner = User::factory()->owner($this->a)->create();

        $this->actingAs($owner)->get('/_test/invoices/'.$this->invoiceA->id)->assertOk()->assertSee($this->invoiceA->number);
        $this->actingAs($owner)->get('/_test/invoices/'.$this->invoiceB->id)->assertNotFound();
    }

    public function test_staff_is_isolated_the_same_way(): void
    {
        $staff = User::factory()->staff($this->b)->create();

        $this->actingAs($staff)->get('/_test/invoices/'.$this->invoiceA->id)->assertNotFound();
        $this->actingAs($staff)->get('/_test/invoices/'.$this->invoiceB->id)->assertOk();
    }

    public function test_policy_denies_cross_business_access_even_without_scope(): void
    {
        $ownerA = User::factory()->owner($this->a)->create();

        $this->assertTrue($ownerA->can('view', $this->invoiceA));
        $this->assertFalse($ownerA->can('view', $this->invoiceB));
        $this->assertFalse($ownerA->can('view', $this->b));
        $this->assertTrue($ownerA->can('view', $this->a));
        $this->assertFalse($ownerA->can('confirmPayment', $this->invoiceA));
    }

    public function test_staff_needs_billing_permission_to_view_invoices(): void
    {
        $staff = User::factory()->staff($this->a)->create();

        $this->assertFalse($staff->can('view', $this->invoiceA));
    }

    public function test_tenant_context_is_reset_between_requests(): void
    {
        $owner = User::factory()->owner($this->a)->create();
        $this->actingAs($owner)->get('/dashboard')->assertOk();

        $this->tenant()->clear();
        $this->assertSame(0, Invoice::count());
    }
}
