<x-layouts.admin :title="($bundle ? $bundle->label : __('admin.base_plan')).' — '.$business->label" :purpose="__('admin.subscription_show_purpose')">
    <div class="grid lg:grid-cols-[1fr_20rem] gap-12">
        <div class="space-y-10 min-w-0">
            <section>
                <div class="flex items-baseline gap-6 mb-5">
                    <x-admin.status :value="$sub->status" />
                    @if ($daysLeft !== null && in_array($sub->status, ['active', 'grace']))
                        <span @class(['figure text-[32px]', 'text-signal' => $daysLeft <= 7])>{{ $daysLeft }}</span><span class="text-mute text-[12px] -ms-4">{{ $sub->status === 'grace' ? __('admin.days_until_lock') : __('admin.days_until_expiry') }}</span>
                    @endif
                </div>
                <x-admin.dl :items="[
                    __('admin.business') => $business->label,
                    __('admin.bundle') => $bundle?->label ?? __('admin.base_plan'),
                    __('admin.features') => $bundle ? $bundle->features->pluck('label')->join(', ') : __('admin.core_only'),
                    __('admin.amount') => fmt_money($sub->amount, $sub->currency).' / '.__('admin.period.'.$sub->period),
                    __('admin.starts') => fmt_date($sub->starts_at, true, $business->timezone),
                    __('admin.expires') => $sub->expires_at ? fmt_date($sub->expires_at, true, $business->timezone) : __('admin.no_end'),
                    __('admin.grace_days') => $sub->grace_days,
                    __('admin.grace_ends') => fmt_date($sub->grace_ends_at, true, $business->timezone),
                    __('admin.warning_7d') => fmt_date($sub->warned_7d_at, true),
                    __('admin.warning_3d') => fmt_date($sub->warned_3d_at, true),
                    __('admin.warning_expired') => fmt_date($sub->warned_expired_at, true),
                    __('admin.cancelled') => $sub->cancelled_at ? fmt_date($sub->cancelled_at, true).' — '.$sub->cancel_reason : '—',
                    __('admin.notes') => $sub->notes ?: '—',
                ]" />
                <p class="hint mt-3">{{ __('admin.timezone_note', ['tz' => $business->timezone]) }}</p>
            </section>

            <section>
                <div class="flex justify-between items-baseline mb-3">
                    <h2 class="section-label">{{ __('admin.invoices') }}</h2>
                    <a href="{{ route('admin.invoices.create', ['subscription' => $sub->id]) }}" class="text-[13px]">{{ __('admin.new_invoice') }}</a>
                </div>
                @include('admin.invoices._table', ['invoices' => $invoices, 'businessNames' => null])
            </section>
        </div>

        <aside class="space-y-8">
            @if ($sub->status !== 'cancelled')
                <form method="POST" action="{{ route('admin.subscriptions.renew', $sub) }}" class="border-t border-ink pt-4" data-confirm="{{ __('admin.confirm_renew') }}" novalidate>
                    @csrf
                    <h2 class="section-label">{{ __('admin.renew') }}</h2>
                    <p class="hint">{{ __('admin.renew_hint') }}</p>
                    <x-admin.field name="expires_at" :label="__('admin.new_expiry')" type="date" required :value="($sub->expires_at && $sub->expires_at->isFuture() ? $sub->expires_at : now())->copy()->setTimezone($business->timezone)->addMonth()->toDateString()" />
                    <button type="submit" class="btn mt-4">{{ __('admin.renew') }}</button>
                </form>
            @endif
            @if (in_array($sub->status, ['scheduled', 'active', 'grace']))
                <section class="border-t border-rule pt-4">
                    <h2 class="section-label mb-2">{{ __('admin.cancel_subscription') }}</h2>
                    <p class="hint mb-3">{{ __('admin.cancel_hint') }}</p>
                    <x-admin.action :action="route('admin.subscriptions.cancel', $sub)" :label="__('admin.cancel_subscription')" :confirm="__('admin.confirm_cancel_subscription')" reason danger />
                </section>
            @endif
            <p class="text-[13px]"><a href="{{ route('admin.businesses.show', $business) }}">{{ __('admin.open_business') }}</a></p>
        </aside>
    </div>
</x-layouts.admin>
