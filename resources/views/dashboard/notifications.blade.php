<x-layouts.owner :title="__('owner.nav_notifications')" :purpose="__('owner.notifications_purpose')">
    @if (auth()->user()->unreadNotifications()->exists())
        <x-slot:actions>
            <form method="POST" action="{{ route('dashboard.notifications.read-all') }}">@csrf<button type="submit" class="btn btn-quiet">{{ __('owner.mark_all_read') }}</button></form>
        </x-slot:actions>
    @endif

    @if ($notifications->isEmpty())
        <x-admin.empty :title="__('owner.no_notifications')" :text="__('owner.no_notifications_text')" />
    @else
        <ul class="strips" role="list" data-cards>
            @foreach ($notifications as $n)
                <li @class(['strip', 'is-new' => ! $n->read_at])>
                    <div class="strip__main"><p class="strip__title">@include('dashboard._notification_text', ['n' => $n, 'bundleNames' => $bundleNames])</p></div>
                    <time class="strip__time" dir="ltr">{{ fmt_date($n->created_at, true, auth()->user()->business->timezone) }}</time>
                    @unless ($n->read_at)
                        <form method="POST" action="{{ route('dashboard.notifications.read', $n->id) }}">@csrf<button type="submit" class="btn btn-quiet btn-sm">{{ __('owner.mark_read') }}</button></form>
                    @endunless
                </li>
            @endforeach
        </ul>
    @endif

    <div class="mt-6">{{ $notifications->links() }}</div>
</x-layouts.owner>
