<x-layouts.owner :title="__('marketing.nav.campaigns')" :purpose="__('marketing.campaigns_purpose')">
    @include('dashboard.marketing._nav')
    <p class="mb-6"><a href="{{ route('dashboard.marketing.campaigns.create') }}" class="btn">{{ __('marketing.campaign_new') }}</a></p>
    @error('campaign')<div class="flash flash-error" role="alert">{{ $message }}</div>@enderror
    @if ($campaigns->isEmpty())
        <x-admin.empty :title="__('marketing.no_campaigns')" :text="__('marketing.no_campaigns_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('marketing.campaign') }}</th><th>{{ __('marketing.dates') }}</th><th>{{ __('marketing.contains') }}</th><th>{{ __('marketing.status') }}</th></tr></thead>
            <tbody>
            @foreach ($campaigns as $c)
                <tr>
                    <td><a href="{{ route('dashboard.marketing.campaigns.edit', $c) }}" class="font-medium">{{ $c->name }}</a>@if ($c->kind !== 'custom')<span class="block text-[12px] text-mute">{{ __('marketing.type.'.$c->kind) }}</span>@endif</td>
                    <td class="text-[13px]">{{ fmt_date($c->starts_at, true, $business->timezone) }} → {{ fmt_date($c->ends_at, true, $business->timezone) }}</td>
                    <td class="text-[13px]">{{ trans_choice('marketing.offers_count', count($c->itemIds('offer')), ['n' => count($c->itemIds('offer'))]) }} · {{ trans_choice('marketing.events_count', count($c->itemIds('event')), ['n' => count($c->itemIds('event'))]) }}@if ($c->theme) · {{ $c->theme->label }}@endif</td>
                    <td>@include('dashboard.marketing._state', ['state' => $c->state()])</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-layouts.owner>
