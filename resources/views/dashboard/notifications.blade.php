<x-layouts.owner :title="__('owner.nav_notifications')" :purpose="__('owner.notifications_purpose')">
    @if (auth()->user()->unreadNotifications()->exists())
        <x-slot:actions>
            <form method="POST" action="{{ route('dashboard.notifications.read-all') }}">@csrf<button type="submit" class="btn btn-quiet">{{ __('owner.mark_all_read') }}</button></form>
        </x-slot:actions>
    @endif

    @forelse ($notifications as $n)
        <div @class(['flex items-start justify-between gap-6 py-4 border-b border-rule', 'border-s-2 border-s-signal ps-3' => ! $n->read_at])>
            <p @class(['text-[15px]', 'font-medium' => ! $n->read_at])>
                @include('dashboard._notification_text', ['n' => $n, 'bundleNames' => $bundleNames])
                <span class="block text-[12px] text-mute mt-1">{{ fmt_date($n->created_at, true, auth()->user()->business->timezone) }}</span>
            </p>
            @unless ($n->read_at)
                <form method="POST" action="{{ route('dashboard.notifications.read', $n->id) }}">@csrf<button type="submit" class="linkbtn">{{ __('owner.mark_read') }}</button></form>
            @endunless
        </div>
    @empty
        <x-admin.empty :title="__('owner.no_notifications')" :text="__('owner.no_notifications_text')" />
    @endforelse

    <div class="mt-6">{{ $notifications->links() }}</div>
</x-layouts.owner>
