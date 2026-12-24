<x-layouts.admin :title="__('admin.prices')" :purpose="__('admin.prices_purpose')">
    @php $bundleNames = $bundles->pluck('label', 'id'); @endphp
    <div class="grid lg:grid-cols-[1fr_20rem] gap-12">
        <div class="min-w-0">
            @if ($prices->isEmpty())
                <x-admin.empty :title="__('admin.no_prices')" :text="__('admin.no_prices_text')" />
            @else
                {{-- One card per plan: today's prices, and the older ones folded away. --}}
                <x-cards>
                    @foreach ($prices->groupBy(fn ($p) => (int) $p->bundle_id)->sortBy(fn ($g, $id) => $id === 0 ? 999 : ($bundles->search(fn ($b) => $b->id === $id) ?: 0)) as $id => $group)
                        @php $now = $group->whereNull('active_to'); $old = $group->whereNotNull('active_to'); @endphp
                        <x-item :title="$id ? ($bundleNames[$id] ?? '—') : __('admin.base_plan')" as="h2">
                            <x-slot:status><span @class(['status', 'status-on' => $now->isNotEmpty(), 'status-off' => $now->isEmpty()])>{{ $now->isNotEmpty() ? __('admin.current_prices') : __('admin.no_price') }}</span></x-slot:status>
                            @foreach ($now as $p)
                                <div class="price-line">
                                    <p class="item__figure">{{ fmt_money($p->amount, $p->currency) }} <span>{{ __('admin.period.'.$p->period) }}</span></p>
                                    <p class="item__note">{{ __('admin.valid_from') }} <bdi>{{ fmt_date($p->active_from) }}</bdi></p>
                                    <x-admin.action :action="route('admin.prices.end', $p)" :label="__('admin.end_price')" :confirm="__('admin.confirm_end_price')" danger class="mt-2" />
                                </div>
                            @endforeach
                            @if ($old->isNotEmpty())
                                <details class="item__more"><summary>{{ __('admin.old_prices') }} ({{ $old->count() }})</summary>
                                    <ul>@foreach ($old as $p)<li>{{ fmt_money($p->amount, $p->currency) }} · {{ __('admin.period.'.$p->period) }}<br><bdi dir="ltr">{{ fmt_date($p->active_from) }} – {{ fmt_date($p->active_to) }}</bdi></li>@endforeach</ul>
                                </details>
                            @endif
                        </x-item>
                    @endforeach
                </x-cards>
                <p class="hint mt-3">{{ __('admin.prices_history_note') }}</p>
            @endif
        </div>

        <form method="POST" action="{{ route('admin.prices.store') }}" class="border-t border-ink pt-4" novalidate>
            @csrf
            <h2 class="section-label mb-2">{{ __('admin.add_price') }}</h2>
            <x-admin.field name="bundle_id" :label="__('admin.plan')" required :options="$bundles->whereNotNull('tier')->pluck('label', 'id')->all()" />
            <x-admin.field name="period" :label="__('admin.period_label')" required value="monthly" :options="['monthly' => __('plans.period.monthly'), 'yearly' => __('plans.period.yearly')]" />
            <p class="hint">{{ __('admin.price_replaces_hint') }}</p>
            <div class="grid grid-cols-[1fr_5rem] gap-3">
                <x-admin.field name="amount" :label="__('admin.amount')" type="number" step="0.01" min="0" required />
                <x-admin.field name="currency" :label="__('admin.currency')" value="USD" required maxlength="3" />
            </div>
            <x-admin.field name="active_from" :label="__('admin.valid_from')" type="date" :value="now()->toDateString()" />
            <button type="submit" class="btn mt-6">{{ __('admin.add_price') }}</button>
        </form>

        {{-- How owners pay: shown in every plan request. No online payment. --}}
        <form method="POST" action="{{ route('admin.prices.payment') }}" class="border-t border-ink pt-4 lg:col-span-2" novalidate data-confirm="{{ __('admin.confirm_payment_instructions') }}">
            @csrf
            <h2 class="section-label mb-2">{{ __('admin.payment_instructions') }}</h2>
            <p class="hint mt-0">{{ __('admin.payment_instructions_hint') }}</p>
            <div class="grid md:grid-cols-2 gap-4">
                <x-admin.field name="instructions_en" :label="__('admin.instructions_en')" type="textarea" :value="$payment['en']" />
                <x-admin.field name="instructions_ar" :label="__('admin.instructions_ar')" type="textarea" :value="$payment['ar']" dir="rtl" />
            </div>
            <label class="flex items-center gap-2 mt-3 text-[14px]"><input type="hidden" name="receipt_required" value="0"><input type="checkbox" name="receipt_required" value="1" @checked($payment['receipt_required'])> {{ __('admin.receipt_required_label') }}</label>
            <button type="submit" class="btn mt-4">{{ __('admin.save') }}</button>
        </form>
    </div>
</x-layouts.admin>
