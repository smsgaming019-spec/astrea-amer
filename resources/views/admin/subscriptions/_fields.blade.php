{{-- Shared subscription fields. Dates are days in the business's own timezone. --}}
@php
    $defaults ??= [];
    $priceOptions = ['' => __('admin.custom_amount')];
    foreach ($prices as $p) {
        $priceOptions[$p->id] = fmt_money($p->amount, $p->currency).' / '.__('admin.period.'.$p->period);
    }
@endphp
<x-admin.field name="price_id" :label="__('admin.price')" :value="$defaults['price_id'] ?? null" :options="$priceOptions" :hint="__('admin.price_hint')" />
<div class="grid grid-cols-[1fr_5rem] gap-3">
    <x-admin.field name="amount" :label="__('admin.amount')" type="number" step="0.01" min="0" :hint="__('admin.amount_hint')" />
    <x-admin.field name="currency" :label="__('admin.currency')" :value="$currency" maxlength="3" />
</div>
<x-admin.field name="period" :label="__('admin.period_label')" required :value="$defaults['period'] ?? 'monthly'" :options="['monthly' => __('admin.period.monthly'), 'yearly' => __('admin.period.yearly'), 'one_time' => __('admin.period.one_time')]" />
<div class="grid grid-cols-2 gap-3">
    <x-admin.field name="starts_at" :label="__('admin.starts')" type="date" required :value="now($tz)->toDateString()" />
    <x-admin.field name="expires_at" :label="__('admin.expires')" type="date" :value="$defaults['expires_at'] ?? null" :hint="__('admin.expires_hint')" />
</div>
<x-admin.field name="grace_days" :label="__('admin.grace_days')" type="number" min="0" max="60" :value="config('astrea.default_grace_days')" :hint="__('admin.grace_hint')" />
<x-admin.field name="notes" :label="__('admin.notes')" type="textarea" />
<p class="hint mt-3">{{ __('admin.timezone_note', ['tz' => $tz]) }}</p>
