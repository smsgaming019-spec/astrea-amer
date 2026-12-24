<x-layouts.owner :title="__('marketing.nav.offers')" :purpose="__('marketing.offers_purpose')">
    <x-slot:actions><a href="{{ route('dashboard.marketing.offers.create') }}" class="btn">{{ __('marketing.offer_new') }}</a></x-slot:actions>
    @include('dashboard.marketing._nav')
    @if ($offers->isEmpty())
        <x-admin.empty :title="__('marketing.no_offers')" :text="__('marketing.no_offers_text')" />
    @else
        <x-cards>
            @foreach ($offers as $o)
                @php $state = $o->state(); $act = ['draft' => 'publish', 'paused' => 'resume'][$state] ?? (in_array($state, ['live', 'scheduled'], true) ? 'pause' : null); @endphp
                <x-item :title="$o->label" as="h2" id="offer-{{ $o->id }}" :img="$o->media ? route('media.show', $o->media->uuid) : null" :href="route('dashboard.marketing.offers.edit', $o)"
                    :facts="[__('marketing.dates') => ($o->starts_at ? fmt_date($o->starts_at, true, $business->timezone) : __('marketing.now')).' – '.($o->ends_at ? fmt_date($o->ends_at, true, $business->timezone) : __('marketing.no_end'))]">
                    <x-slot:status>@include('dashboard.marketing._state', ['state' => $o->is_active && isset($controlled[$o->id]) ? 'campaign' : $state])
                        <span class="item__move">
                            <form method="POST" action="{{ route('dashboard.marketing.offers.move', [$o, 'up']) }}">@csrf<button class="chip-btn" @disabled($loop->first) aria-label="{{ __('marketing.move_up', ['name' => $o->label]) }}">↑</button></form>
                            <form method="POST" action="{{ route('dashboard.marketing.offers.move', [$o, 'down']) }}">@csrf<button class="chip-btn" @disabled($loop->last) aria-label="{{ __('marketing.move_down', ['name' => $o->label]) }}">↓</button></form>
                        </span>
                    </x-slot:status>
                    <p class="item__figure">{{ $o->new_price !== null ? fmt_money($o->new_price, $o->currency) : '—' }}@if ($o->old_price !== null) <s>{{ fmt_money($o->old_price, $o->currency) }}</s>@endif</p>
                    @if (isset($controlled[$o->id]))<p class="item__note">{{ __('marketing.in_campaign', ['name' => $controlled[$o->id]]) }}</p>@endif
                    <x-slot:actions>
                        @if ($act)<form method="POST" action="{{ route('dashboard.marketing.offers.action', [$o, $act]) }}">@csrf<button class="btn btn-quiet btn-sm">{{ __('marketing.offer_'.$act) }}</button></form>@endif
                        <a href="{{ route('dashboard.marketing.offers.edit', $o) }}" class="btn btn-sm">{{ __('admin.edit') }}<span class="sr-only"> — {{ $o->label }}</span></a>
                    </x-slot:actions>
                </x-item>
            @endforeach
        </x-cards>
        <p class="hint mt-4">{{ __('marketing.offers_hint') }}</p>
    @endif
</x-layouts.owner>
