<x-layouts.admin :title="__('admin.activation_requests')" :purpose="__('admin.requests_purpose')">
    <nav class="flex gap-5 mb-6 text-[13px]" aria-label="{{ __('admin.filter') }}">
        @foreach (['pending', 'approved', 'rejected', 'all'] as $s)
            <a href="{{ route('admin.requests.index', ['status' => $s]) }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => $status === $s, 'text-mute' => $status !== $s])>{{ $s === 'all' ? __('admin.all') : __('admin.status.'.$s) }}</a>
        @endforeach
    </nav>

    @if ($requests->isEmpty())
        <x-admin.empty :title="__('admin.no_requests')" :text="__('admin.no_pending_requests_text')" />
    @else
        <table class="table">
            <thead><tr><th>{{ __('admin.business') }}</th><th>{{ __('admin.bundle') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('admin.requested') }}</th><th>{{ __('admin.decided') }}</th></tr></thead>
            <tbody>
            @foreach ($requests as $r)
                <tr>
                    <td><a href="{{ route('admin.requests.show', $r) }}" class="font-medium">{{ $businessNames[$r->business_id] ?? '—' }}</a></td>
                    <td>{{ $r->bundle_id ? ($bundleNames[$r->bundle_id] ?? '—') : __('admin.base_plan') }}</td>
                    <td><x-admin.status :value="$r->status" /></td>
                    <td class="text-mute">{{ fmt_date($r->created_at, true) }}</td>
                    <td class="text-mute">{{ fmt_date($r->decided_at, true) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-6">{{ $requests->links() }}</div>
    @endif
</x-layouts.admin>
