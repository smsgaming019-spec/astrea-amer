{{--
    Official ASTREA logo (supplied artwork, transparent, public/brand). Never redraw, recolour or distort it.
    The artwork is white with a transparent background, so place it only on a dark surface
    (the admin sidebar and the sign-in band are black). No box, border or background of its own.
    Only this outer wrapper is ever animated (loading state), never the artwork itself.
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
