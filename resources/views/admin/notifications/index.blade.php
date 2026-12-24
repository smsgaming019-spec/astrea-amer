<x-layouts.admin :title="__('admin.notifications')" :purpose="__('admin.notifications_purpose')">
    <x-slot:actions>
        @if (auth()->user()->unreadNotifications()->exists())
            <x-admin.action :action="route('admin.notifications.read-all')" :label="__('admin.mark_all_read')" />
        @endif
    </x-slot:actions>

    <x-pill-tabs :label="__('admin.filter')" :tabs="[[__('admin.all'), route('admin.notifications.index'), ! $only], [__('admin.unread'), route('admin.notifications.index', ['show' => 'unread']), (bool) $only]]" />

    @if ($notifications->isEmpty())
        <x-admin.empty :title="__('admin.no_notifications')" :text="__('admin.no_notifications_text')" />
    @else
        <ul class="strips" role="list" data-cards>
            @foreach ($notifications as $n)
                @php
                    $d = $n->data;
                    $business = $businessNames[$d['business_id'] ?? 0] ?? '—';
                    $bundle = isset($d['bundle_id']) ? ($bundleNames[$d['bundle_id']] ?? '—') : __('admin.base_plan');
                    [$text, $href] = match ($d['kind'] ?? '') {
                        'activation_requested' => [isset($d['bundle_id']) ? __('admin.n_activation', ['business' => $business, 'bundle' => $bundle]) : __('admin.n_renewal', ['business' => $business]), route('admin.requests.show', $d['activation_request_id'])],
                        'subscription_stage' => [__('admin.n_stage.'.$d['stage'], ['business' => $business, 'bundle' => $bundle]), route('admin.subscriptions.show', $d['subscription_id'])],
                        default => [__('admin.n_unknown'), null],
                    };
                @endphp
                <li @class(['strip', 'is-new' => ! $n->read_at])>
                    <div class="strip__main"><p class="strip__title">@if ($href)<a href="{{ $href }}">{{ $text }}</a>@else{{ $text }}@endif</p></div>
                    <time class="strip__time" dir="ltr">{{ fmt_date($n->created_at, true) }}</time>
                    @unless ($n->read_at)
                        <form method="POST" action="{{ route('admin.notifications.read', $n->id) }}">@csrf<button type="submit" class="btn btn-quiet btn-sm">{{ __('admin.mark_read') }}</button></form>
                    @endunless
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</x-layouts.admin>
