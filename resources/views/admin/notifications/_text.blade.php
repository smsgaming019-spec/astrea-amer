{{-- One notification as a short line with its link (Overview). Same wording as the notifications page. --}}
@php
    $d = $n->data;
    $business = \App\Models\Business::withTrashed()->find($d['business_id'] ?? 0)?->label ?? '—';
    $bundle = isset($d['bundle_id']) ? (\App\Models\Bundle::find($d['bundle_id'])?->label ?? '—') : __('admin.base_plan');
    [$text, $href] = match ($d['kind'] ?? '') {
        'activation_requested' => [isset($d['bundle_id']) ? __('admin.n_activation', ['business' => $business, 'bundle' => $bundle]) : __('admin.n_renewal', ['business' => $business]), route('admin.requests.show', $d['activation_request_id'])],
        'subscription_stage' => [__('admin.n_stage.'.$d['stage'], ['business' => $business, 'bundle' => $bundle]), route('admin.subscriptions.show', $d['subscription_id'])],
        default => [__('admin.n_unknown'), null],
    };
@endphp
@if ($href)<a href="{{ $href }}">{{ $text }}</a>@else{{ $text }}@endif
