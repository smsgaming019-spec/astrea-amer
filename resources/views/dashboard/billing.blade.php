<x-layouts.owner :title="__('owner.nav_billing')" :purpose="__('owner.billing_purpose')">
    <div>
        <h2 class="section-title mb-4">{{ __('owner.subscriptions') }}</h2>
        @if ($subscriptions->isEmpty())
            <x-admin.empty :title="__('owner.no_subscriptions')" :text="__('owner.no_subscriptions_text')" />
        @else
            <x-cards>
                @foreach ($subscriptions as $s)
                    <x-item :title="$s->bundle_id ? ($bundleNames[$s->bundle_id] ?? '—') : __('owner.base_plan')" :figure="fmt_money($s->amount, $s->currency)" :unit="__('admin.period.'.$s->period)"
                        :facts="[__('admin.starts') => fmt_date($s->starts_at, tz: $business->timezone), __('admin.expires') => $s->expires_at ? fmt_date($s->expires_at, tz: $business->timezone) : __('admin.no_end')]">
                        <x-slot:status><x-admin.status :value="$s->status" /></x-slot:status>
                        @if ($s->status === 'grace')<p class="item__note is-alert">{{ __('admin.grace_until', ['date' => fmt_date($s->grace_ends_at, tz: $business->timezone)]) }}</p>@endif
                    </x-item>
                @endforeach
            </x-cards>
        @endif
    </div>

    <div class="mt-12">
        <h2 class="section-title mb-4">{{ __('admin.invoices') }}</h2>
        @if ($invoices->isEmpty())
            <x-admin.empty :title="__('owner.no_invoices')" :text="''" />
        @else
            <x-cards>
                @foreach ($invoices as $i)
                    <x-item :title="$i->number" ltr :figure="fmt_money($i->total, $i->currency)" :facts="[__('admin.issued') => fmt_date($i->issue_date), __('admin.due') => fmt_date($i->due_date)]">
                        <x-slot:status><x-admin.status :value="$i->status" />@if ($i->status === 'issued' && $i->due_date?->isPast())<span class="status status-danger">{{ __('admin.overdue') }}</span>@endif</x-slot:status>
                    </x-item>
                @endforeach
            </x-cards>
        @endif
    </div>
    <p class="hint mt-8">{{ __('owner.payment_note') }}</p>
</x-layouts.owner>
