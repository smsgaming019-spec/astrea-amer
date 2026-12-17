<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InvoiceRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\Subscription;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $service)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $filter = $request->query('filter');

        $invoices = Invoice::query()
            ->when(in_array($status, ['draft', 'issued', 'paid', 'void'], true), fn ($q) => $q->where('status', $status))
            ->when($filter === 'overdue', fn ($q) => $q->where('status', 'issued')->whereNotNull('due_date')->where('due_date', '<', now()->toDateString()))
            ->when($request->integer('business'), fn ($q, $id) => $q->where('business_id', $id))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.invoices.index', [
            'invoices' => $invoices, 'status' => $status, 'filter' => $filter,
            'businessNames' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'name_ar'])->pluck('label', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        $sub = $request->integer('subscription') ? Subscription::find($request->integer('subscription')) : null;
        $business = $sub ? Business::find($sub->business_id) : ($request->integer('business') ? Business::find($request->integer('business')) : null);

        return view('admin.invoices.form', [
            'invoice' => new Invoice(['currency' => $sub?->currency ?? $business?->currency ?? 'USD', 'subscription_id' => $sub?->id]),
            'items' => $sub ? [['description' => '', 'quantity' => 1, 'unit_price' => $sub->amount]] : [],
            'businesses' => Business::where('is_demo', false)->orderBy('name_en')->get(['id', 'name_en', 'name_ar', 'currency']),
            'selectedBusiness' => $business?->id,
        ]);
    }

    public function store(InvoiceRequest $request)
    {
        $data = $request->validated();
        $business = Business::findOrFail($data['business_id']);
        $this->guardSubscription($data['subscription_id'] ?? null, $business->id);

        $invoice = $this->service->createDraft($business, $data, $request->user());

        return redirect()->route('admin.invoices.show', $invoice)->with('success', __('admin.invoice_created'));
    }

    public function show(Invoice $invoice)
    {
        return view('admin.invoices.show', [
            'invoice' => $invoice->load('items'),
            'business' => Business::withTrashed()->findOrFail($invoice->business_id),
            'confirmer' => $invoice->confirmed_by ? User::withTrashed()->find($invoice->confirmed_by) : null,
        ]);
    }

    public function edit(Invoice $invoice)
    {
        if ($invoice->status !== 'draft') {
            return redirect()->route('admin.invoices.show', $invoice)->with('error', __('admin.invoice_wrong_status'));
        }

        return view('admin.invoices.form', [
            'invoice' => $invoice,
            'items' => $invoice->items->map->only(['description', 'quantity', 'unit_price'])->all(),
            'businesses' => collect(),
            'selectedBusiness' => $invoice->business_id,
        ]);
    }

    public function update(InvoiceRequest $request, Invoice $invoice)
    {
        $data = $request->validated();
        $this->guardSubscription($data['subscription_id'] ?? null, $invoice->business_id);
        $this->service->updateDraft($invoice, $data, $request->user());

        return redirect()->route('admin.invoices.show', $invoice)->with('success', __('admin.saved'));
    }

    public function issue(Request $request, Invoice $invoice)
    {
        $this->service->issue($invoice, $request->user());

        return back()->with('success', __('admin.invoice_issued'));
    }

    public function pay(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'card_terminal', 'other'])],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
        ]);
        $this->service->markPaid($invoice, $data, $request->user());

        return back()->with('success', __('admin.invoice_paid'));
    }

    public function void(ReasonRequest $request, Invoice $invoice)
    {
        $this->service->void($invoice, $request->validated('reason'), $request->user());

        return back()->with('success', __('admin.invoice_voided'));
    }

    private function guardSubscription(?int $subscriptionId, int $businessId): void
    {
        if ($subscriptionId && Subscription::find($subscriptionId)?->business_id !== $businessId) {
            throw ValidationException::withMessages(['subscription_id' => __('admin.subscription_mismatch')]);
        }
    }
}
