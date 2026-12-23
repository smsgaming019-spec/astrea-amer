<x-layouts.owner :title="__('marketing.nav.events')" :purpose="__('marketing.events_purpose')">
    @include('dashboard.marketing._nav')
    <p class="mb-6"><a href="{{ route('dashboard.marketing.events.create') }}" class="btn">{{ __('marketing.event_new') }}</a></p>
    @if ($events->isEmpty())
        <x-admin.empty :title="__('marketing.no_events')" :text="__('marketing.no_events_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('marketing.event') }}</th><th>{{ __('marketing.type_label') }}</th><th>{{ __('marketing.dates') }}</th><th>{{ __('marketing.on_page') }}</th></tr></thead>
            <tbody>
            @foreach ($events as $e)
                <tr>
                    <td><a href="{{ route('dashboard.marketing.events.edit', $e) }}" class="font-medium">{{ $e->label }}</a>
                        <span class="block text-[12px] text-mute">{{ trans_choice('marketing.items_count', $e->items_count, ['n' => $e->items_count]) }}@if (isset($controlled[$e->id])) · {{ __('marketing.in_campaign', ['name' => $controlled[$e->id]]) }}@endif</span></td>
                    <td>{{ __('marketing.type.'.$e->type) }}</td>
                    <td class="text-[13px]">{{ fmt_date($e->starts_at, ! $e->repeats(), $business->timezone) }} → {{ fmt_date($e->ends_at, ! $e->repeats(), $business->timezone) }}
                        @if ($e->repeats())<span class="block text-mute">{{ __('marketing.repeat_summary', ['days' => collect($e->monthDays() ?: $e->repeatDays())->map(fn ($d) => $e->monthDays() ? $d : __('marketing.weekday_short.'.$d))->implode(', '), 'from' => substr($e->daily_start, 0, 5), 'to' => substr($e->daily_end, 0, 5)]) }}</span>@endif</td>
                    @php
                        $next = $e->nextStart($business->timezone);
                        $state = $e->status !== 'active' ? 'off' : (isset($controlled[$e->id]) ? 'campaign' : ($e->isInWindow(null, $business->timezone) ? 'live' : ($e->ends_at->isPast() ? 'ended' : 'scheduled')));
                    @endphp
                    <td>@include('dashboard.marketing._state', ['state' => $state])
                        @if ($state === 'scheduled' && $next)<span class="block text-[12px] text-mute mt-1">{{ __('marketing.next_start', ['when' => fmt_date($next, true, $business->timezone)]) }}</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-layouts.owner>
