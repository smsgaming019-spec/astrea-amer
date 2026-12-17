<x-layouts.owner :title="__('owner.nav_billing')" :purpose="__('owner.billing_purpose')">
    <section>
        <h2 class="section-label border-b border-ink pb-2">{{ __('owner.subscriptions') }}</h2>
        @if ($subscriptions->isEmpty())
            <x-admin.empty :title="__('owner.no_subscriptions')" :text="__('owner.no_subscriptions_text')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('admin.bundle') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('admin.starts') }}</th><th>{{ __('admin.expires') }}</th><th class="text-end">{{ __('admin.amount') }}</th></tr></thead>
                <tbody>
                @foreach ($subscriptions as $s)
                    <tr>
                        <td>{{ $s->bundle_id ? ($bundleNames[$s->bundle_id] ?? '—') : __('owner.base_plan') }}</td>
                        <td><x-admin.status :value="$s->status" /></td>
                        <td>{{ fmt_date($s->starts_at, tz: $business->timezone) }}</td>
                        <td>{{ $s->expires_at ? fmt_date($s->expires_at, tz: $business->timezone) : __('admin.no_end') }}@if($s->status === 'grace')<span class="block text-[12px] text-signal">{{ __('admin.grace_until', ['date' => fmt_date($s->grace_ends_at, tz: $business->timezone)]) }}</span>@endif</td>
                        <td class="text-end tabular-nums">{{ fmt_money($s->amount, $s->currency) }} / {{ __('admin.period.'.$s->period) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    <section class="mt-12">
        <h2 class="section-label border-b border-ink pb-2">{{ __('admin.invoices') }}</h2>
        @if ($invoices->isEmpty())
            <x-admin.empty :title="__('owner.no_invoices')" :text="''" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('admin.number') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('admin.issued') }}</th><th>{{ __('admin.due') }}</th><th class="text-end">{{ __('admin.total') }}</th></tr></thead>
                <tbody>
                @foreach ($invoices as $i)
                    <tr>
                        <td class="tabular-nums">{{ $i->number }}</td>
                        <td><x-admin.status :value="$i->status" /></td>
                        <td>{{ fmt_date($i->issue_date) }}</td>
                        <td>{{ fmt_date($i->due_date) }}@if($i->status === 'issued' && $i->due_date?->isPast())<span class="block text-[12px] text-danger">{{ __('admin.overdue') }}</span>@endif</td>
                        <td class="text-end tabular-nums">{{ fmt_money($i->total, $i->currency) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
    <p class="hint mt-8">{{ __('owner.payment_note') }}</p>
</x-layouts.owner>
