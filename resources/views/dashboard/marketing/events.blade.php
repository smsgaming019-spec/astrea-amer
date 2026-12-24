<x-layouts.owner :title="__('marketing.nav.events')" :purpose="__('marketing.events_purpose')">
    <x-slot:actions><a href="{{ route('dashboard.marketing.events.create') }}" class="btn">{{ __('marketing.event_new') }}</a></x-slot:actions>
    @include('dashboard.marketing._nav')
    @if ($events->isEmpty())
        <x-admin.empty :title="__('marketing.no_events')" :text="__('marketing.no_events_text')" />
    @else
        <x-cards>
            @foreach ($events as $e)
                @php
                    $next = $e->nextStart($business->timezone);
                    $state = $e->status !== 'active' ? 'off' : (isset($controlled[$e->id]) ? 'campaign' : ($e->isInWindow(null, $business->timezone) ? 'live' : ($e->ends_at->isPast() ? 'ended' : 'scheduled')));
                    $repeat = $e->repeats() ? __('marketing.repeat_summary', ['days' => collect($e->monthDays() ?: $e->repeatDays())->map(fn ($d) => $e->monthDays() ? $d : __('marketing.weekday_short.'.$d))->implode(', '), 'from' => substr($e->daily_start, 0, 5), 'to' => substr($e->daily_end, 0, 5)]) : null;
                @endphp
                <x-item :title="$e->label" as="h2" :href="route('dashboard.marketing.events.edit', $e)" :sub="__('marketing.type.'.$e->type)"
                    :facts="[__('marketing.dates') => fmt_date($e->starts_at, ! $e->repeats(), $business->timezone).' – '.fmt_date($e->ends_at, ! $e->repeats(), $business->timezone)]">
                    <x-slot:status>@include('dashboard.marketing._state', ['state' => $state])</x-slot:status>
                    @if ($repeat)<p class="item__text">{{ $repeat }}</p>@endif
                    <p class="item__note">{{ trans_choice('marketing.items_count', $e->items_count, ['n' => $e->items_count]) }}@if (isset($controlled[$e->id])) · {{ __('marketing.in_campaign', ['name' => $controlled[$e->id]]) }}@endif</p>
                    @if ($state === 'scheduled' && $next)<p class="item__note">{{ __('marketing.next_start', ['when' => fmt_date($next, true, $business->timezone)]) }}</p>@endif
                    <x-slot:actions><a href="{{ route('dashboard.marketing.events.edit', $e) }}" class="btn btn-quiet btn-sm">{{ __('admin.edit') }}<span class="sr-only"> — {{ $e->label }}</span></a></x-slot:actions>
                </x-item>
            @endforeach
        </x-cards>
    @endif
</x-layouts.owner>
