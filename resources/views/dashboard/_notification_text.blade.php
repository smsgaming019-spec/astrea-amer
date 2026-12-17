{{-- One owner notification as a plain sentence. Expects $n; $bundleNames optional. --}}
@php
    $d = $n->data;
    $names = $bundleNames ?? \App\Models\Bundle::all()->pluck('label', 'id');
    $bundle = isset($d['bundle_id']) ? ($names[$d['bundle_id']] ?? '—') : __('owner.base_plan');
@endphp
@switch($d['kind'] ?? '')
    @case('subscription_stage')
        {{ __('owner.n_stage.'.($d['stage'] ?? 'unknown'), ['bundle' => $bundle]) }}
        @break
    @case('activation_decided')
        {{ __('owner.n_decided.'.($d['decision'] ?? 'unknown'), ['bundle' => $bundle]) }}
        @if (! empty($d['note'])) <span class="text-mute">— {{ $d['note'] }}</span>@endif
        @break
    @case('loyalty_alert')
        {{ __('loyalty.n_alert.'.($d['alert'] ?? 'no_prizes'), ['prize' => $d['prize'] ?? '—']) }}
        @break
    @default
        {{ __('owner.n_unknown') }}
@endswitch
