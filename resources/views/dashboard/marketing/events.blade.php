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
                    <td class="text-[13px]">{{ fmt_date($e->starts_at, true, $business->timezone) }} → {{ fmt_date($e->ends_at, true, $business->timezone) }}</td>
                    <td>@include('dashboard.marketing._state', ['state' => $e->status !== 'active' ? 'off' : (isset($controlled[$e->id]) ? 'campaign' : ($e->isInWindow() ? 'live' : ($e->starts_at->isFuture() ? 'scheduled' : 'ended')))])</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-layouts.owner>
