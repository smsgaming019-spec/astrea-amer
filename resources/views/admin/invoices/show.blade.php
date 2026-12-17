<x-layouts.admin :title="$invoice->number ?? __('admin.draft_number', ['id' => $invoice->id])" :purpose="__('admin.invoice_show_purpose', ['business' => $business->label])">
    <div class="grid lg:grid-cols-[1fr_20rem] gap-12">
        <div class="min-w-0">
            <div class="mb-6"><x-admin.status :value="$invoice->status" /></div>
            <x-admin.dl :items="[
                __('admin.business') => $business->label,
                __('admin.issued') => fmt_date($invoice->issued_at, true),
                __('admin.due') => fmt_date($invoice->due_date),
                __('admin.paid') => $invoice->paid_at ? fmt_date($invoice->paid_at, true).' · '.__('admin.method.'.$invoice->payment_method).($invoice->payment_reference ? ' · '.$invoice->payment_reference : '') : '—',
                __('admin.confirmed_by') => $confirmer?->name ?? '—',
                __('admin.voided') => $invoice->voided_at ? fmt_date($invoice->voided_at, true).' — '.$invoice->void_reason : '—',
                __('admin.notes') => $invoice->notes ?: '—',
            ]" />

            <table class="table mt-8">
                <thead><tr><th>{{ __('admin.description') }}</th><th class="num">{{ __('admin.quantity') }}</th><th class="num">{{ __('admin.unit_price') }}</th><th class="num">{{ __('admin.total') }}</th></tr></thead>
                <tbody>
                @foreach ($invoice->items as $item)
                    <tr><td>{{ $item->description }}</td><td class="num">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</td><td class="num">{{ number_format($item->unit_price, 2) }}</td><td class="num">{{ number_format($item->total, 2) }}</td></tr>
                @endforeach
                <tr><td colspan="3" class="text-end text-mute">{{ __('admin.subtotal') }}</td><td class="num">{{ number_format($invoice->subtotal, 2) }}</td></tr>
                <tr><td colspan="3" class="text-end text-mute">{{ __('admin.tax') }}</td><td class="num">{{ number_format($invoice->tax, 2) }}</td></tr>
                <tr><td colspan="3" class="text-end font-semibold">{{ __('admin.total') }}</td><td class="num font-semibold">{{ fmt_money($invoice->total, $invoice->currency) }}</td></tr>
                </tbody>
            </table>
        </div>

        <aside class="space-y-8">
            @if ($invoice->status === 'draft')
                <section class="border-t border-ink pt-4 space-y-3">
                    <p class="hint">{{ __('admin.issue_hint') }}</p>
                    <x-admin.action :action="route('admin.invoices.issue', $invoice)" :label="__('admin.issue')" :confirm="__('admin.confirm_issue')" />
                    <a href="{{ route('admin.invoices.edit', $invoice) }}" class="btn btn-quiet">{{ __('admin.edit') }}</a>
                </section>
            @endif
            @if ($invoice->status === 'issued')
                <form method="POST" action="{{ route('admin.invoices.pay', $invoice) }}" class="border-t border-ink pt-4" data-confirm="{{ __('admin.confirm_paid', ['total' => fmt_money($invoice->total, $invoice->currency)]) }}" novalidate>
                    @csrf
                    <h2 class="section-label">{{ __('admin.confirm_payment') }}</h2>
                    <p class="hint">{{ __('admin.confirm_payment_hint') }}</p>
                    <x-admin.field name="payment_method" :label="__('admin.payment_method')" required value="cash" :options="['cash' => __('admin.method.cash'), 'bank_transfer' => __('admin.method.bank_transfer'), 'card_terminal' => __('admin.method.card_terminal'), 'other' => __('admin.method.other')]" />
                    <x-admin.field name="payment_reference" :label="__('admin.payment_reference')" />
                    <x-admin.field name="paid_at" :label="__('admin.paid_on')" type="datetime-local" required :value="now()->format('Y-m-d\TH:i')" />
                    <button type="submit" class="btn mt-4">{{ __('admin.mark_paid') }}</button>
                </form>
            @endif
            @if (in_array($invoice->status, ['draft', 'issued']))
                <section class="border-t border-rule pt-4">
                    <h2 class="section-label mb-2">{{ __('admin.void') }}</h2>
                    <x-admin.action :action="route('admin.invoices.void', $invoice)" :label="__('admin.void')" :confirm="__('admin.confirm_void')" reason danger />
                </section>
            @endif
            <p class="text-[13px] space-y-1">
                <a href="{{ route('admin.businesses.show', $business) }}" class="block">{{ __('admin.open_business') }}</a>
                @if ($invoice->subscription_id)<a href="{{ route('admin.subscriptions.show', $invoice->subscription_id) }}" class="block">{{ __('admin.view_subscription') }}</a>@endif
            </p>
        </aside>
    </div>
</x-layouts.admin>
