<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manual invoices: draft → issued (numbered) → paid (payment confirmed by Super Admin) or void.
 * Totals are always computed on the server.
 */
class InvoiceService
{
    public function __construct(private AuditLogger $audit, private TenantContext $tenant)
    {
    }

    public function createDraft(Business $business, array $data, User $actor): Invoice
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($business, $data, $actor) {
            $invoice = new Invoice;
            $invoice->forceFill(['business_id' => $business->id, 'status' => 'draft']);
            $this->fillAndSave($invoice, $data);
            $this->audit->log('invoice.created', $invoice, after: ['total' => $invoice->total, 'currency' => $invoice->currency], actor: $actor);

            return $invoice;
        }));
    }

    public function updateDraft(Invoice $invoice, array $data, User $actor): Invoice
    {
        $this->assertStatus($invoice, ['draft']);

        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($invoice, $data, $actor) {
            $before = ['total' => $invoice->total];
            $invoice->items()->delete();
            $this->fillAndSave($invoice, $data);
            $this->audit->log('invoice.updated', $invoice, before: $before, after: ['total' => $invoice->total], actor: $actor);

            return $invoice;
        }));
    }

    public function issue(Invoice $invoice, User $actor): Invoice
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($invoice, $actor) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($locked, ['draft']);

            $prefix = 'INV-'.now()->format('Y').'-';
            $last = Invoice::where('number', 'like', $prefix.'%')->lockForUpdate()->orderByDesc('number')->value('number');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            $locked->forceFill([
                'number' => $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT),
                'status' => 'issued',
                'issued_at' => now(),
                'issue_date' => now()->toDateString(),
            ])->save();

            $this->audit->log('invoice.issued', $locked, after: ['number' => $locked->number], actor: $actor);

            return $locked;
        }));
    }

    public function markPaid(Invoice $invoice, array $data, User $actor): Invoice
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($invoice, $data, $actor) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($locked, ['issued']);

            $locked->forceFill([
                'status' => 'paid',
                'paid_at' => $data['paid_at'],
                'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'confirmed_by' => $actor->id,
            ])->save();

            $this->audit->log('invoice.paid', $locked, after: ['method' => $locked->payment_method, 'reference' => $locked->payment_reference, 'paid_at' => (string) $locked->paid_at], actor: $actor);

            return $locked;
        }));
    }

    public function void(Invoice $invoice, string $reason, User $actor): Invoice
    {
        return $this->tenant->asPlatform(fn () => DB::transaction(function () use ($invoice, $reason, $actor) {
            $locked = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertStatus($locked, ['draft', 'issued']);

            $before = $locked->status;
            $locked->forceFill(['status' => 'void', 'voided_at' => now(), 'void_reason' => $reason])->save();
            $this->audit->log('invoice.voided', $locked, before: ['status' => $before], after: ['reason' => $reason], actor: $actor);

            return $locked;
        }));
    }

    private function fillAndSave(Invoice $invoice, array $data): void
    {
        $items = collect($data['items'])->map(fn ($i) => [
            'description' => $i['description'],
            'quantity' => round((float) $i['quantity'], 2),
            'unit_price' => round((float) $i['unit_price'], 2),
            'total' => round((float) $i['quantity'] * (float) $i['unit_price'], 2),
        ]);

        $subtotal = round($items->sum('total'), 2);
        $tax = round((float) ($data['tax'] ?? 0), 2);

        $invoice->forceFill([
            'subscription_id' => $data['subscription_id'] ?? null,
            'issue_date' => $invoice->issue_date ?? now()->toDateString(),
            'due_date' => $data['due_date'] ?? null,
            'currency' => $data['currency'],
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => round($subtotal + $tax, 2),
            'notes' => $data['notes'] ?? null,
        ])->save();

        $invoice->items()->createMany($items->all());
    }

    private function assertStatus(Invoice $invoice, array $allowed): void
    {
        if (! in_array($invoice->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('admin.invoice_wrong_status')]);
        }
    }
}
