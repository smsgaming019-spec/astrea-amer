<x-layouts.admin :title="__('admin.activation_requests')" :purpose="__('admin.requests_purpose')">
    <nav class="flex flex-wrap gap-1 mb-6 text-[13.5px]" aria-label="{{ __('admin.filter') }}">
        @foreach (['pending', 'approved', 'rejected', 'all'] as $s)
            <a href="{{ route('admin.requests.index', ['status' => $s]) }}" @class(['rounded-full px-3.5 py-1.5 no-underline', 'bg-ink text-paper font-medium' => $status === $s, 'text-graphite hover:bg-mist' => $status !== $s]) @if($status === $s) aria-current="page" @endif>{{ $s === 'all' ? __('admin.all') : __('admin.status.'.$s) }}</a>
        @endforeach
    </nav>

    @if ($requests->isEmpty())
        <x-admin.empty :title="__('admin.no_requests')" :text="__('admin.no_pending_requests_text')" />
    @else
        <div class="panel p-0 sm:p-0 overflow-x-auto">
            <table class="table min-w-[56rem]">
                <thead><tr>
                    <th class="ps-5">{{ __('admin.business') }}</th><th>{{ __('admin.bundle') }}</th><th class="num">{{ __('admin.amount_reported') }}</th><th>{{ __('admin.payment_reference') }}</th>
                    <th>{{ __('admin.payment_state') }}</th><th>{{ __('admin.requested') }}</th><th class="pe-5"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr></thead>
                <tbody>
                @foreach ($requests as $r)
                    <tr>
                        <td class="ps-5 font-medium">{{ $businessNames[$r->business_id] ?? '—' }}</td>
                        <td>{{ $r->bundle_id ? ($bundleNames[$r->bundle_id] ?? '—') : __('admin.base_plan') }}</td>
                        <td class="num">{{ $r->payment_amount !== null ? fmt_money($r->payment_amount, $r->payment_currency) : '—' }}</td>
                        <td>@if ($r->payment_reference)<span class="chip">{{ $r->payment_reference }}</span>@else<span class="text-mute">—</span>@endif</td>
                        <td>@if ($r->status === 'pending')<x-admin.payment-state :req="$r" />@else<x-admin.status :value="$r->status" />@endif</td>
                        <td class="text-mute text-[12.5px]">{{ fmt_date($r->created_at, true) }}</td>
                        <td class="pe-5 text-end"><a href="{{ route('admin.requests.show', $r) }}" @class(['btn btn-sm', 'btn-quiet' => $r->status !== 'pending'])>{{ $r->status === 'pending' ? __('admin.review') : __('admin.open') }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $requests->links() }}</div>
    @endif
</x-layouts.admin>
