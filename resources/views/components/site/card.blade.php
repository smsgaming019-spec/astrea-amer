@props(['tone' => 'black', 'qr'])
{{-- The physical ASTREA card (CLAUDE.md §6), drawn in HTML/CSS: the light fallback when 3D is not used.
     Black card: white print. White card: ink print. The logo is the supplied artwork in the matching colourway. --}}
<div {{ $attributes->merge(['class' => 'pcard pcard--'.$tone]) }} role="img" aria-label="ASTREA NFC card — {{ $tone }}">
    <div class="pcard__left">
        <img class="pcard__logo" src="{{ asset($tone === 'black' ? 'brand/astrea-logo.svg' : 'brand/astrea-logo-ink.svg') }}" alt="" width="565" height="545">
        <div class="pcard__tap">
            <svg viewBox="0 0 48 48" class="pcard__nfc" aria-hidden="true"><path d="M14 12c6 7 6 17 0 24M22 8c9 10 9 22 0 32M30 4c12 12 12 28 0 40" fill="none" stroke="#d6001c" stroke-width="3.2" stroke-linecap="round"/></svg>
            <span class="pcard__tapme">TAP ME</span>
            <span class="pcard__nfctext">NFC</span>
        </div>
    </div>
    <div class="pcard__or"><span>OR</span></div>
    <div class="pcard__right">
        <span class="pcard__qr"><img src="{{ $qr }}" alt="" width="120" height="120"></span>
        <span class="pcard__scan">SCAN ME</span>
    </div>
</div>
