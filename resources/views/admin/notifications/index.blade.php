<x-layouts.admin :title="__('admin.notifications')" :purpose="__('admin.notifications_purpose')">
    <x-slot:actions>
        @if (auth()->user()->unreadNotifications()->exists())
            <x-admin.action :action="route('admin.notifications.read-all')" :label="__('admin.mark_all_read')" />
        @endif
    </x-slot:actions>

    <nav class="flex gap-5 mb-6 text-[13px]">
        <a href="{{ route('admin.notifications.index') }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => ! $only, 'text-mute' => $only])>{{ __('admin.all') }}</a>
        <a href="{{ route('admin.notifications.index', ['show' => 'unread']) }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => $only, 'text-mute' => ! $only])>{{ __('admin.unread') }}</a>
    </nav>

    @if ($notifications->isEmpty())
        <x-admin.empty :title="__('admin.no_notifications')" :text="__('admin.no_notifications_text')" />
    @else
        <ul class="border-t border-ink divide-y divide-rule">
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
                <li @class(['py-3 flex flex-wrap justify-between gap-4', 'font-medium' => ! $n->read_at])>
                    <span class="flex gap-3 items-baseline">
                        <span @class(['inline-block w-1.5 h-1.5 shrink-0', 'bg-signal' => ! $n->read_at, 'bg-rule' => $n->read_at]) aria-hidden="true"></span>
                        @if ($href)<a href="{{ $href }}">{{ $text }}</a>@else{{ $text }}@endif
                    </span>
                    <span class="flex gap-4 items-baseline text-[12px] text-mute">
                        {{ fmt_date($n->created_at, true) }}
                        @unless ($n->read_at)
                            <form method="POST" action="{{ route('admin.notifications.read', $n->id) }}">@csrf<button type="submit" class="linkbtn text-[12px]">{{ __('admin.mark_read') }}</button></form>
                        @endunless
                    </span>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
</x-layouts.admin>
