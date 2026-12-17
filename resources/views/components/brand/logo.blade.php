{{--
    Official ASTREA logo (supplied artwork, public/brand). Never redraw, recolour or distort it.
    The artwork is white, so it always sits on its own original dark background (#231f20).
    Only the outer tile is ever animated (loading state), never the artwork itself.
    variant: full (emblem + wordmark) | symbol (emblem only)
--}}
@props(['variant' => 'full'])
@php
    $full = $variant === 'full';
    [$src, $w, $h] = $full ? ['brand/astrea-logo.svg', 565, 545] : ['brand/astrea-symbol.svg', 535, 535];
@endphp
<span {{ $attributes->merge(['class' => 'brand-mark brand-mark--'.($full ? 'full' : 'symbol')]) }}>
    <img src="{{ asset($src) }}" alt="ASTREA" width="{{ $w }}" height="{{ $h }}" decoding="async">
</span>
