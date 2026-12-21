@php
    $bundleName = $bundle?->label ?? __('admin.base_plan');
    $features = $bundle ? $bundle->features->pluck('label')->join(', ') : __('admin.base_plan_features');
    $ownerList = $owners->pluck('email')->join(', ') ?: __('admin.no_owner');
    $reported = $req->paymentReported();
    $verified = $req->paymentVerified();
    $enabled = $req->status === 'approved';
    $amount = $req->payment_amount !== null ? fmt_money($req->payment_amount, $req->payment_currency) : '—';
    $retired = $bundle && ! $bundle->isPlan();
@endphp
<x-layouts.admin :title="__('admin.request_title', ['bundle' => $bundleName, 'business' => $business->label])" :purpose="__('admin.request_purpose')">
    <x-slot:actions>
        <a href="{{ route('admin.businesses.show', $business) }}" class="btn btn-quiet">{{ __('admin.open_business') }}</a>
    </x-slot:actions>

    {{-- Three separate facts, never merged: reported (owner) → verified (Super Admin) → enabled (approval). --}}
    <ol class="grid md:grid-cols-3 gap-px bg-rule border border-rule rounded-[var(--radius-m)] overflow-hidden mb-6" aria-label="{{ __('admin.pay_steps_label') }}">
        <li class="bg-paper p-5">
            <p class="section-label">01 · {{ __('admin.pay_step_reported') }}</p>
            @if ($reported)
                <p class="mt-2">@if ($verified)<span class="status status-on">{{ __('admin.pay_reported_done') }}</span>@else<span class="status status-alert">{{ __('admin.pay_reported_short') }}</span>@endif</p>
                <dl class="mt-3 text-[13.5px] space-y-1">
                    <div class="flex gap-2"><dt class="text-mute">{{ __('admin.amount') }}:</dt><dd class="tabular-nums font-medium">{{ $amount }}</dd></div>
                    <div class="flex gap-2"><dt class="text-mute">{{ __('admin.payment_reference') }}:</dt><dd>@if($req->payment_reference)<span class="chip">{{ $req->payment_reference }}</span>@else — @endif</dd></div>
                </dl>
            @else
                <p class="mt-2"><span class="status status-off">{{ __('admin.pay.none') }}</span></p>
                <p class="hint">{{ __('admin.pay_none_hint') }}</p>
            @endif
        </li>
        <li class="bg-paper p-5">
            <p class="section-label">02 · {{ __('admin.pay_step_verified') }}</p>
            @if ($verified)
                <p class="mt-2"><span class="status status-on">{{ __('admin.pay.verified') }}</span></p>
                <p class="mt-3 text-[13.5px] text-mute">{{ __('admin.verified_by_on', ['name' => $verifier?->name ?? '—', 'date' => fmt_date($req->payment_verified_at, true)]) }}</p>
            @else
                <p class="mt-2"><span class="status status-off">{{ __('admin.pay_not_verified') }}</span></p>
                @if ($req->status === 'pending')
                    <form method="POST" action="{{ route('admin.requests.verify-payment', $req) }}" class="mt-3"
                          data-confirm="{{ __('admin.confirm_verify_payment', ['business' => $business->label, 'bundle' => $bundleName, 'amount' => $amount, 'ref' => $req->payment_reference ?: '—']) }}">
                        @csrf
                        <button type="submit" class="btn btn-quiet btn-sm">{{ __('admin.mark_payment_verified') }}</button>
                    </form>
                    <p class="hint">{{ __('admin.verify_hint') }}</p>
                @endif
            @endif
        </li>
        <li class="bg-paper p-5">
            <p class="section-label">03 · {{ __('admin.pay_step_enabled') }}</p>
            @if ($enabled)
                <p class="mt-2"><span class="status status-on">{{ __('admin.pay.enabled') }}</span></p>
            @elseif ($req->status === 'pending')
                <p class="mt-2"><span class="status status-off">{{ __('admin.not_enabled_yet') }}</span></p>
                <p class="hint">{{ __('admin.enable_hint') }}</p>
            @else
                <p class="mt-2"><x-admin.status :value="$req->status" /></p>
            @endif
        </li>
    </ol>

    <div class="grid xl:grid-cols-[1fr_24rem] gap-6 items-start">
        <section class="panel" aria-labelledby="h-req">
            <h2 id="h-req" class="font-semibold text-[16px] mb-3">{{ __('admin.request_details') }}</h2>
            <x-admin.dl :items="[
                __('admin.business') => $business->label,
                __('admin.plan') => $bundleName,
                __('admin.plan_from') => $current?->label ?? __('admin.no_plan'),
                __('admin.billing_period') => $req->period ? __('plans.period.'.$req->period) : '—',
                __('admin.quoted_price') => $req->quoted_amount !== null ? fmt_money($req->quoted_amount, $req->quoted_currency) : __('plans.price_on_request'),
                __('admin.turns_on') => $features,
                __('admin.status_label') => __('admin.status.'.$req->status),
                __('admin.requested') => fmt_date($req->created_at, true),
                __('admin.requested_by') => $requester?->name ?? '—',
                __('admin.message') => $req->message ?: '—',
                __('admin.owners_notified') => $ownerList,
                __('admin.decided') => fmt_date($req->decided_at, true),
                __('admin.decided_by') => $decider?->name ?? '—',
                __('admin.decision_note') => $req->decision_note ?: '—',
            ]" />
            @if ($req->receipt_path)
                <p class="mt-4"><a href="{{ route('admin.requests.receipt', $req) }}" target="_blank" rel="noopener" class="btn btn-quiet btn-sm">{{ __('admin.view_receipt') }}</a></p>
            @endif
            <p class="hint mt-4">{{ __('admin.audit_note') }}</p>
        </section>

        @if ($req->status === 'pending')
            <div class="space-y-6">
                {{-- Approve = the only step that enables the plan. The confirmation lists who and what is affected. --}}
                @if ($retired)
                    <div class="panel"><h2 class="font-semibold text-[16px]">{{ __('admin.approve_and_unlock') }}</h2><p class="text-[13.5px] mt-2">{{ __('admin.retired_bundle_request') }}</p></div>
                @else
                <form method="POST" action="{{ route('admin.requests.approve', $req) }}" class="panel" novalidate
                      data-confirm="{{ __('admin.confirm_approve_full', ['bundle' => $bundleName, 'business' => $business->label, 'owners' => $ownerList, 'features' => $features, 'payment' => $verified ? __('admin.pay.verified') : ($reported ? __('admin.pay_reported_unverified') : __('admin.pay.none'))]) }}">
                    @csrf
                    <h2 class="font-semibold text-[16px]">{{ __('admin.approve_and_unlock') }}</h2>
                    <p class="hint mb-1">{{ __('admin.approve_explainer') }}</p>
                    @unless ($verified)
                        <p class="mt-3 rounded-[var(--radius-s)] border border-gold/40 bg-[#fbf6ee] px-3 py-2 text-[13px] text-gold-deep">{{ __('admin.approve_unverified_warning') }}</p>
                    @endunless
                    @include('admin.subscriptions._fields', ['prices' => $prices, 'currency' => $business->currency, 'tz' => $business->timezone, 'defaults' => $defaults])
                    <x-admin.field name="decision_note" :label="__('admin.decision_note')" />
                    <button type="submit" class="btn w-full mt-6">{{ __('admin.approve_and_unlock') }}</button>
                </form>
                @endif

                <form method="POST" action="{{ route('admin.requests.reject', $req) }}" class="panel" novalidate
                      data-confirm="{{ __('admin.confirm_reject_full', ['bundle' => $bundleName, 'business' => $business->label, 'owners' => $ownerList]) }}">
                    @csrf
                    <h2 class="font-semibold text-[16px]">{{ __('admin.reject') }}</h2>
                    <x-admin.field name="reason" :label="__('admin.reason')" required :hint="__('admin.reject_hint')" />
                    <button type="submit" class="btn btn-danger w-full mt-4">{{ __('admin.reject') }}</button>
                </form>
            </div>
        @endif
    </div>
</x-layouts.admin>
