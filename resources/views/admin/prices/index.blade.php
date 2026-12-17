<x-layouts.admin :title="__('admin.prices')" :purpose="__('admin.prices_purpose')">
    @php $bundleNames = $bundles->pluck('label', 'id'); @endphp
    <div class="grid lg:grid-cols-[1fr_20rem] gap-12">
        <div class="min-w-0">
            @if ($prices->isEmpty())
                <x-admin.empty :title="__('admin.no_prices')" :text="__('admin.no_prices_text')" />
            @else
                <table class="table">
                    <thead><tr><th>{{ __('admin.bundle') }}</th><th>{{ __('admin.period_label') }}</th><th class="num">{{ __('admin.amount') }}</th><th>{{ __('admin.valid') }}</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($prices as $p)
                        <tr @class(['text-mute' => $p->active_to])>
                            <td>{{ $p->bundle_id ? $bundleNames[$p->bundle_id] : __('admin.base_plan') }}</td>
                            <td>{{ __('admin.period.'.$p->period) }}</td>
                            <td class="num">{{ fmt_money($p->amount, $p->currency) }}</td>
                            <td>{{ fmt_date($p->active_from) }} → {{ $p->active_to ? fmt_date($p->active_to) : __('admin.now') }}</td>
                            <td class="text-end">
                                @unless ($p->active_to)
                                    <x-admin.action :action="route('admin.prices.end', $p)" :label="__('admin.end_price')" :confirm="__('admin.confirm_end_price')" danger class="justify-end" />
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <p class="hint mt-3">{{ __('admin.prices_history_note') }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.prices.store') }}" class="border-t border-ink pt-4" novalidate>
            @csrf
            <h2 class="section-label mb-2">{{ __('admin.add_price') }}</h2>
            <x-admin.field name="bundle_id" :label="__('admin.bundle')" :options="['' => __('admin.base_plan')] + $bundleNames->all()" />
            <x-admin.field name="period" :label="__('admin.period_label')" required value="monthly" :options="['monthly' => __('admin.period.monthly'), 'yearly' => __('admin.period.yearly'), 'one_time' => __('admin.period.one_time')]" />
            <div class="grid grid-cols-[1fr_5rem] gap-3">
                <x-admin.field name="amount" :label="__('admin.amount')" type="number" step="0.01" min="0" required />
                <x-admin.field name="currency" :label="__('admin.currency')" value="USD" required maxlength="3" />
            </div>
            <x-admin.field name="active_from" :label="__('admin.valid_from')" type="date" :value="now()->toDateString()" />
            <button type="submit" class="btn mt-6">{{ __('admin.add_price') }}</button>
        </form>
    </div>
</x-layouts.admin>
