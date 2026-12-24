{{-- One small drawing of a guide step: a simplified ASTREA screen where the thing to press lights up in gold.
     Decorative (the written step says the same). Names come from the real screens; the hand moves in guide.js / app.css. --}}
@props(['scene'])
@php
    [$kind, $a, $b] = array_pad($scene, 3, null);
    $hand = '<svg class="gs-hand" viewBox="0 0 24 24" width="26" height="26" aria-hidden="true"><path d="M9 11.5V4.8a1.8 1.8 0 0 1 3.600 0v5.400l5.200 1a2.400 2.400 0 0 1 1.900 2.700l-.7 4.300a3.500 3.500 0 0 1-3.400 2.900h-3.500a3.500 3.500 0 0 1-2.700-1.300l-4-5a1.700 1.700 0 0 1 2.500-2.300z" fill="#fff" stroke="#231f20" stroke-width="1.300" stroke-linejoin="round"/></svg>';
    $press = fn (string $label) => '<span class="gs-btn is-target">'.e($label).$hand.'</span>';
    $phone = in_array($kind, ['tap', 'signin'], true);
@endphp
<div class="gs gs--{{ $kind }}" aria-hidden="true">
    @if ($phone)
        @if ($kind === 'tap')
            <span class="gs-card"><x-brand.logo variant="symbol" tone="gold" /></span>
        @endif
        <span class="gs-phone is-target">
            <b></b>
            @if ($kind === 'signin')<i class="gs-in"></i><i class="gs-in"></i><i class="gs-go"></i>@else<i></i><i></i><i></i>@endif
            <x-icon name="check" :size="26" />
        </span>
    @else
        <div class="gs-top"><span class="gs-dot"></span><span @class(['gs-menu', 'is-target' => $kind === 'menu'])>{{ __('admin.menu') }}</span></div>
        <div class="gs-body">
            @switch ($kind)
                @case('menu')
                    <div class="gs-tiles">
                        <span class="gs-tile"></span>
                        <span class="gs-tile is-target"><x-icon :name="$b" :size="20" /><em>{{ __($a) }}</em>{!! $hand !!}</span>
                        <span class="gs-tile"></span><span class="gs-tile"></span><span class="gs-tile"></span><span class="gs-tile"></span>
                    </div>
                    @break
                @case('top')
                    <div class="gs-row"><strong>{{ __($a) }}</strong>{!! $press(__($b)) !!}</div>
                    <div class="gs-tiles"><span class="gs-tile"></span><span class="gs-tile"></span><span class="gs-tile"></span></div>
                    @break
                @case('card')
                    <div class="gs-cards">
                        <span class="gs-one"><i class="gs-round"></i><i class="gs-line"></i></span>
                        <span class="gs-one is-near"><i class="gs-round"></i><i class="gs-line"></i>{!! $press(__($a)) !!}</span>
                    </div>
                    @break
                @case('form')
                    <div class="gs-form">
                        @forelse ($a as $label)<span class="gs-field"><em>{{ __($label) }}</em><span @class(['gs-input', 'is-target' => ! $b])><i></i></span></span>
                        @empty<i class="gs-input"></i><i class="gs-input"></i>@endforelse
                        @if ($b){!! $press(__($b)) !!}@endif
                    </div>
                    @break
                @case('checks')
                    <strong>{{ __($a) }}</strong>
                    <div class="gs-checks">@for ($i = 0; $i < 3; $i++)<span><i @class(['is-target' => $i < 2])></i><i class="gs-line"></i></span>@endfor</div>
                    @break
                @case('file')
                    <div class="gs-steps">@for ($i = 1; $i <= 3; $i++)<i @class(['is-on' => $i === $a])>{{ $i }}</i>@endfor</div>
                    <span class="gs-drop"><span class="gs-file">HTML</span><span class="gs-file">ZIP</span></span>
                    {!! $press(__($b)) !!}
                    @break
                @case('links')
                    <div class="gs-steps">@for ($i = 1; $i <= 3; $i++)<i @class(['is-on' => $i === $a])>{{ $i }}</i>@endfor</div>
                    <div class="gs-links"><span>Instagram</span><span>WhatsApp</span><span>Google Maps</span></div>
                    {!! $press(__($b)) !!}
                    @break
                @case('section')
                    <span class="gs-panel"><strong>{{ __($a) }}</strong><i class="gs-line"></i>{!! $press(__($b)) !!}</span>
                    @break
                @case('link')
                    <span class="gs-panel gs-panel--link"><em @class(['gs-url', 'is-target' => ! $a]) dir="ltr">https://…/t/a1b2c3</em>{!! $a ? $press(__($a)) : $hand !!}</span>
                    @break
                @case('qr')
                    <div class="gs-qr"><x-icon name="qr" :size="62" />{!! $press(__($a)) !!}</div>
                    @break
                @case('bar')
                    <div class="gs-page"><i class="gs-round"></i><i class="gs-line"></i><i class="gs-line"></i></div>
                    <div class="gs-bar">{!! $press(__($a)) !!}</div>
                    @break
            @endswitch
        </div>
    @endif
</div>
