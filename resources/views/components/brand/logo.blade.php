{{--
    Official ASTREA logo (supplied artwork, transparent, public/brand). Never redraw, stretch, rotate or add effects.
    Brand Book colourways only:
      tone="gold" — Champagne Gold, on Ink Black surfaces (primary)
      tone="ink"  — Ink Black, on white or ivory surfaces
    The colourway files differ from the supplied artwork only in fill colour; the paths are unchanged.
    Gold on white is not approved. Only the outer wrapper may be animated, never the artwork.
    variant: full (emblem + wordmark) | symbol (emblem only)
--}}
@props(['variant' => 'full', 'tone' => 'gold'])
@php
    $full = $variant === 'full';
    $tone = in_array($tone, ['gold', 'ink'], true) ? $tone : 'gold';
    [$src, $w, $h] = $full ? ["brand/astrea-logo-{$tone}.svg", 565, 545] : ["brand/astrea-symbol-{$tone}.svg", 535, 535];
@endphp
<span {{ $attributes->merge(['class' => 'brand-mark brand-mark--'.($full ? 'full' : 'symbol')]) }}>
    <img src="{{ asset($src) }}" alt="ASTREA" width="{{ $w }}" height="{{ $h }}" decoding="async">
</span>
