<x-layouts.owner :title="__('marketing.nav.offers')" :purpose="__('marketing.offers_purpose')">
    @include('dashboard.marketing._nav')
    <p class="mb-6"><a href="{{ route('dashboard.marketing.offers.create') }}" class="btn">{{ __('marketing.offer_new') }}</a></p>
    @if ($offers->isEmpty())
        <x-admin.empty :title="__('marketing.no_offers')" :text="__('marketing.no_offers_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th></th><th>{{ __('marketing.offer') }}</th><th>{{ __('marketing.price') }}</th><th>{{ __('marketing.dates') }}</th><th>{{ __('marketing.on_page') }}</th></tr></thead>
            <tbody>
            @foreach ($offers as $o)
                <tr>
                    <td class="w-16">@if ($o->media)<img src="{{ route('media.show', $o->media->uuid) }}" alt="" class="w-14 h-10 object-cover border border-rule">@endif</td>
                    <td><a href="{{ route('dashboard.marketing.offers.edit', $o) }}" class="font-medium">{{ $o->label }}</a>
                        @if (isset($controlled[$o->id]))<span class="block text-[12px] text-mute">{{ __('marketing.in_campaign', ['name' => $controlled[$o->id]]) }}</span>@endif</td>
                    <td class="num">@if ($o->old_price !== null)<s class="text-mute">{{ fmt_money($o->old_price, $o->currency) }}</s> @endif{{ $o->new_price !== null ? fmt_money($o->new_price, $o->currency) : '—' }}</td>
                    <td class="text-[13px]">{{ $o->starts_at ? fmt_date($o->starts_at, true, $business->timezone) : __('marketing.now') }} → {{ $o->ends_at ? fmt_date($o->ends_at, true, $business->timezone) : __('marketing.no_end') }}</td>
                    <td>@include('dashboard.marketing._state', ['state' => ! $o->is_active ? 'off' : (isset($controlled[$o->id]) ? 'campaign' : ($o->isInWindow() ? 'live' : ($o->starts_at && $o->starts_at->isFuture() ? 'scheduled' : 'ended')))])</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <p class="hint mt-4">{{ __('marketing.offers_hint') }}</p>
    @endif
</x-layouts.owner>
