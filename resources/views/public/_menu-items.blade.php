{{-- Products of one menu category: name and price on one line, like a printed menu. --}}
<ul class="menu-items">
    @foreach ($items as $item)
        <li id="item-{{ $item->id }}" @class(['has-img' => $item->media])>
            @if ($item->media)<img src="{{ route('media.show', $item->media->uuid) }}" alt="" width="72" height="72" loading="lazy" decoding="async">@endif
            <div class="menu-item">
                <h4>{{ $item->label }}</h4>
                @if ($item->price !== null)
                    <p class="menu-price">
                        @if ($item->livePrice !== null)<s><span class="sr">{{ __('marketing.public.was') }}</span> <bdi dir="ltr">{{ fmt_money($item->price, $business->currency) }}</bdi></s> <strong><bdi dir="ltr">{{ fmt_money($item->livePrice, $business->currency) }}</bdi></strong>@else<bdi dir="ltr">{{ fmt_money($item->price, $business->currency) }}</bdi>@endif
                    </p>
                @endif
                @if ($item->description)<p class="menu-desc" dir="auto">{{ $item->description }}</p>@endif
            </div>
        </li>
    @endforeach
</ul>
