{{-- One record as one card: name and state on top, one big figure, labelled facts, buttons at the bottom.
     facts: ['Label' => 'value']; null or '' values are left out. --}}
@props(['title', 'href' => null, 'sub' => null, 'img' => null, 'mark' => null, 'figure' => null, 'unit' => null, 'facts' => [], 'as' => 'h3', 'ltr' => false])
<li {{ $attributes->merge(['class' => 'item']) }}>
    @isset($status)<div class="item__status">{{ $status }}</div>@endisset
    <div class="item__head">
        @if ($img)<img src="{{ $img }}" alt="" width="52" height="52" class="item__mark" loading="lazy">
        @elseif ($mark !== null)<span class="item__mark item__mark--letter" aria-hidden="true">{{ mb_strtoupper(mb_substr($mark, 0, 1)) }}</span>@endif
        <div class="min-w-0">
            <{{ $as }} class="item__title" dir="{{ $ltr ? 'ltr' : 'auto' }}">@if ($href)<a href="{{ $href }}">{{ $title }}</a>@else{{ $title }}@endif</{{ $as }}>
            @if ($sub)<p class="item__sub"><bdi>{{ $sub }}</bdi></p>@endif
        </div>
    </div>
    @if ($figure !== null)<p class="item__figure">{{ $figure }}@if ($unit) <span>{{ $unit }}</span>@endif</p>@endif
    @if ($facts = array_filter($facts, fn ($v) => $v !== null && $v !== ''))
        <dl class="item__facts">
            @foreach ($facts as $label => $value)<div><dt>{{ $label }}</dt><dd><bdi>{{ $value }}</bdi></dd></div>@endforeach
        </dl>
    @endif
    {{ $slot }}
    @isset($actions)<div class="item__actions">{{ $actions }}</div>@endisset
</li>
