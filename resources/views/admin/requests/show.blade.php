<x-layouts.admin :title="__('admin.request_title', ['bundle' => $bundle?->label ?? __('admin.base_plan'), 'business' => $business->label])" :purpose="__('admin.request_purpose')">
    <div class="grid lg:grid-cols-[1fr_22rem] gap-12">
        <section>
            <x-admin.dl :items="[
                __('admin.business') => $business->label,
                __('admin.bundle') => $bundle?->label ?? __('admin.base_plan'),
                __('admin.status_label') => __('admin.status.'.$req->status),
                __('admin.requested') => fmt_date($req->created_at, true),
                __('admin.requested_by') => $requester?->name ?? '—',
                __('admin.message') => $req->message ?: '—',
                __('admin.decided') => fmt_date($req->decided_at, true),
                __('admin.decided_by') => $decider?->name ?? '—',
                __('admin.decision_note') => $req->decision_note ?: '—',
            ]" />
            <p class="mt-6 text-[13px]"><a href="{{ route('admin.businesses.show', $business) }}">{{ __('admin.open_business') }}</a></p>
        </section>

        @if ($req->status === 'pending')
            <div class="space-y-10">
                <form method="POST" action="{{ route('admin.requests.approve', $req) }}" class="border-t border-ink pt-4" data-confirm="{{ __('admin.confirm_approve', ['bundle' => $bundle?->label ?? __('admin.base_plan'), 'business' => $business->label]) }}" novalidate>
                    @csrf
                    <h2 class="section-label">{{ __('admin.approve_and_unlock') }}</h2>
                    <p class="hint mb-2">{{ __('admin.approve_explainer') }}</p>
                    @include('admin.subscriptions._fields', ['prices' => $prices, 'currency' => $business->currency, 'tz' => $business->timezone])
                    <x-admin.field name="decision_note" :label="__('admin.decision_note')" />
                    <button type="submit" class="btn mt-6">{{ __('admin.approve_and_unlock') }}</button>
                </form>

                <form method="POST" action="{{ route('admin.requests.reject', $req) }}" class="border-t border-rule pt-4" data-confirm="{{ __('admin.confirm_reject') }}" novalidate>
                    @csrf
                    <h2 class="section-label">{{ __('admin.reject') }}</h2>
                    <x-admin.field name="reason" :label="__('admin.reason')" required :hint="__('admin.reject_hint')" />
                    <button type="submit" class="btn btn-danger mt-4">{{ __('admin.reject') }}</button>
                </form>
            </div>
        @endif
    </div>
</x-layouts.admin>
