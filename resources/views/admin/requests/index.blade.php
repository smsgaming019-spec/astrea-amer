<x-layouts.admin :title="__('admin.activation_requests')" :purpose="__('admin.requests_purpose')">
    <x-pill-tabs :label="__('admin.filter')" :tabs="array_map(fn ($s) => [$s === 'all' ? __('admin.all') : __('admin.status.'.$s), route('admin.requests.index', ['status' => $s]), $status === $s], ['pending', 'approved', 'rejected', 'all'])" />

    @if ($requests->isEmpty())
        <x-admin.empty :title="__('admin.no_requests')" :text="__('admin.no_pending_requests_text')" />
    @else
        <x-cards>
            @foreach ($requests as $r)
                @php $who = $businessNames[$r->business_id] ?? '—'; @endphp
                <x-item :title="$who" as="h2" :mark="$who" :sub="$r->bundle_id ? ($bundleNames[$r->bundle_id] ?? '—') : __('admin.base_plan')"
                    :facts="[__('admin.amount_reported') => $r->payment_amount !== null ? fmt_money($r->payment_amount, $r->payment_currency) : '—', __('admin.payment_reference') => $r->payment_reference, __('admin.requested') => fmt_date($r->created_at, true)]">
                    <x-slot:status>@if ($r->status === 'pending')<x-admin.payment-state :req="$r" />@else<x-admin.status :value="$r->status" />@endif</x-slot:status>
                    <x-slot:actions><a href="{{ route('admin.requests.show', $r) }}" @class(['btn btn-sm', 'btn-quiet' => $r->status !== 'pending'])>{{ $r->status === 'pending' ? __('admin.review') : __('admin.open') }}<span class="sr-only"> — {{ $who }}</span></a></x-slot:actions>
                </x-item>
            @endforeach
        </x-cards>
        <div class="mt-6">{{ $requests->links() }}</div>
    @endif
</x-layouts.admin>
