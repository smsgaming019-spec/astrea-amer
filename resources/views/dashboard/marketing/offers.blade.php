<x-layouts.owner :title="__('marketing.nav.offers')" :purpose="__('marketing.offers_purpose')">
    @include('dashboard.marketing._nav')
    <p class="mb-6"><a href="{{ route('dashboard.marketing.offers.create') }}" class="btn">{{ __('marketing.offer_new') }}</a></p>
    @if ($offers->isEmpty())
        <x-admin.empty :title="__('marketing.no_offers')" :text="__('marketing.no_offers_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th><span class="sr-only">{{ __('marketing.order') }}</span></th><th></th><th>{{ __('marketing.offer') }}</th><th>{{ __('marketing.price') }}</th><th>{{ __('marketing.dates') }}</th><th>{{ __('marketing.on_page') }}</th><th><span class="sr-only">{{ __('marketing.actions') }}</span></th></tr></thead>
            <tbody>
            @foreach ($offers as $o)
                @php $state = $o->state(); @endphp
                <tr id="offer-{{ $o->id }}">
                    <td class="whitespace-nowrap">
                        <form method="POST" action="{{ route('dashboard.marketing.offers.move', [$o, 'up']) }}" class="inline">@csrf<button class="chip-btn" @disabled($loop->first) aria-label="{{ __('marketing.move_up', ['name' => $o->label]) }}">↑</button></form>
                        <form method="POST" action="{{ route('dashboard.marketing.offers.move', [$o, 'down']) }}" class="inline">@csrf<button class="chip-btn" @disabled($loop->last) aria-label="{{ __('marketing.move_down', ['name' => $o->label]) }}">↓</button></form>
                    </td>
                    <td class="w-16">@if ($o->media)<img src="{{ route('media.show', $o->media->uuid) }}" alt="" class="w-14 h-10 object-cover border border-rule">@endif</td>
                    <td><a href="{{ route('dashboard.marketing.offers.edit', $o) }}" class="font-medium">{{ $o->label }}</a>
                        @if (isset($controlled[$o->id]))<span class="block text-[12px] text-mute">{{ __('marketing.in_campaign', ['name' => $controlled[$o->id]]) }}</span>@endif</td>
                    <td class="num">@if ($o->old_price !== null)<s class="text-mute">{{ fmt_money($o->old_price, $o->currency) }}</s> @endif{{ $o->new_price !== null ? fmt_money($o->new_price, $o->currency) : '—' }}</td>
                    <td class="text-[13px]">{{ $o->starts_at ? fmt_date($o->starts_at, true, $business->timezone) : __('marketing.now') }} → {{ $o->ends_at ? fmt_date($o->ends_at, true, $business->timezone) : __('marketing.no_end') }}</td>
                    <td>@include('dashboard.marketing._state', ['state' => $o->is_active && isset($controlled[$o->id]) ? 'campaign' : $state])</td>
                    <td class="whitespace-nowrap text-end">
                        @php $act = ['draft' => 'publish', 'paused' => 'resume'][$state] ?? (in_array($state, ['live', 'scheduled'], true) ? 'pause' : null); @endphp
                        @if ($act)
                            <form method="POST" action="{{ route('dashboard.marketing.offers.action', [$o, $act]) }}" class="inline">@csrf<button class="btn btn-quiet btn-sm">{{ __('marketing.offer_'.$act) }}</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <p class="hint mt-4">{{ __('marketing.offers_hint') }}</p>
    @endif
</x-layouts.owner>
