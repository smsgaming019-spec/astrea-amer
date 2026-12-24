<x-layouts.owner :title="__('marketing.nav.campaigns')" :purpose="__('marketing.campaigns_purpose')">
    <x-slot:actions><a href="{{ route('dashboard.marketing.campaigns.create') }}" class="btn">{{ __('marketing.campaign_new') }}</a></x-slot:actions>
    @include('dashboard.marketing._nav')
    @error('campaign')<div class="flash flash-error" role="alert">{{ $message }}</div>@enderror
    @if ($campaigns->isEmpty())
        <x-admin.empty :title="__('marketing.no_campaigns')" :text="__('marketing.no_campaigns_text')" />
    @else
        <x-cards>
            @foreach ($campaigns as $c)
                <x-item :title="$c->name" as="h2" :href="route('dashboard.marketing.campaigns.edit', $c)" :sub="$c->kind !== 'custom' ? __('marketing.type.'.$c->kind) : null"
                    :facts="[__('marketing.dates') => fmt_date($c->starts_at, true, $business->timezone).' – '.fmt_date($c->ends_at, true, $business->timezone), __('marketing.contains') => trans_choice('marketing.offers_count', count($c->itemIds('offer')), ['n' => count($c->itemIds('offer'))]).' · '.trans_choice('marketing.events_count', count($c->itemIds('event')), ['n' => count($c->itemIds('event'))]).($c->theme ? ' · '.$c->theme->label : '')]">
                    <x-slot:status>@include('dashboard.marketing._state', ['state' => $c->state()])</x-slot:status>
                    <x-slot:actions><a href="{{ route('dashboard.marketing.campaigns.edit', $c) }}" class="btn btn-quiet btn-sm">{{ __('admin.edit') }}<span class="sr-only"> — {{ $c->name }}</span></a></x-slot:actions>
                </x-item>
            @endforeach
        </x-cards>
    @endif
</x-layouts.owner>
