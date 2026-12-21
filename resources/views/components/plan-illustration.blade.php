{{--
    Plan illustrations (unified brief part 6). The markup is the final frame; motion.js plays it in.
      essential — a phone comes near the NFC stand and the business menu opens on its screen
      growth    — the Happy Hour countdown starts and an offer slides in
      premium   — the seventh loyalty point fills gold and the reward wheel turns
    Pictures only (sample shapes, no real data); the card's text says what the plan does.
--}}
@props(['plan'])
@php
    // Reward wheel: six segments around (198, 60), radius 34.
    $seg = function (int $i) {
        $a1 = deg2rad(-90 + $i * 60);
        $a2 = deg2rad(-90 + ($i + 1) * 60);
        $p = fn ($a) => round(198 + 34 * cos($a), 2).' '.round(60 + 34 * sin($a), 2);
        return 'M198 60 L'.$p($a1).' A34 34 0 0 1 '.$p($a2).' Z';
    };
@endphp
<svg class="illus" viewBox="0 0 240 120" direction="ltr" data-illus="{{ $plan }}" role="img" aria-label="{{ __('plans.illus.'.$plan) }}">
    @if ($plan === 'essential')
        {{-- NFC stand: white acrylic L, reclined panel, the black ASTREA card on it. --}}
        <rect class="paper line" x="150" y="96" width="70" height="6" rx="3"/>
        <path class="paper line" d="M162 96 L170 34 Q171 30 175 30 L205 30 Q209 30 208 34 L200 96 Z"/>
        <path class="ink" d="M178 44 L201 44 L197 80 L174 80 Z"/>
        <path class="gline" d="M184 56 q4 5 0 10" stroke-width="1.5"/>
        <path class="gline wave" d="M150 54 q-5 6 0 12"/>
        <path class="gline wave" d="M144 50 q-9 10 0 20"/>
        <path class="gline wave" d="M138 46 q-13 14 0 28"/>
        {{-- The phone, already near the stand; its screen shows the menu. --}}
        <g class="phone">
            <rect class="ink" x="82" y="18" width="48" height="88" rx="8"/>
            <rect class="paper" x="86" y="26" width="40" height="72" rx="4"/>
            <g class="menu">
                <rect class="gold" x="90" y="31" width="22" height="5" rx="2.5"/>
                @foreach ([0, 1, 2, 3] as $i)
                    <g><rect class="stone" x="90" y="{{ 44 + $i * 12 }}" width="20" height="3.5" rx="1.75"/><rect class="ink" x="115" y="{{ 44 + $i * 12 }}" width="7" height="3.5" rx="1.75"/></g>
                @endforeach
            </g>
        </g>
    @elseif ($plan === 'growth')
        {{-- Happy Hour countdown. --}}
        <g class="clock">
            <rect class="ink" x="18" y="26" width="98" height="42" rx="9"/>
            <circle class="gold" cx="32" cy="47" r="3.5"/>
            <text class="count" x="76" y="52" text-anchor="middle" font-size="17">00:57</text>
            <rect class="stone" x="18" y="80" width="74" height="4" rx="2"/>
            <rect class="stone" x="18" y="90" width="48" height="4" rx="2"/>
        </g>
        {{-- The offer: a dish, a price line and the discount badge. --}}
        <g class="offer">
            <rect class="paper line" x="128" y="16" width="94" height="88" rx="10"/>
            <rect class="soft" x="136" y="24" width="78" height="42" rx="6"/>
            <circle class="paper line" cx="175" cy="45" r="15"/>
            <circle class="gold" cx="175" cy="45" r="8"/>
            <rect class="ink" x="136" y="74" width="52" height="4.5" rx="2.25"/>
            <rect class="stone" x="136" y="85" width="34" height="4" rx="2"/>
            <g class="badge">
                <rect class="ink" x="184" y="18" width="36" height="17" rx="8.5"/>
                <text x="202" y="30" text-anchor="middle" font-size="10">-20%</text>
            </g>
        </g>
    @else
        {{-- Seven loyalty points: six in ink, the seventh in gold. --}}
        @foreach (range(0, 5) as $i)
            <circle class="ink pt" cx="{{ 22 + $i * 19 }}" cy="60" r="7"/>
        @endforeach
        <circle class="line" cx="136" cy="60" r="7.5" fill="none"/>
        <circle class="gold pt7" cx="136" cy="60" r="7"/>
        {{-- The reward wheel. --}}
        <g class="wheel">
            <g class="disc" data-origin="198 60">
                @foreach (range(0, 5) as $i)
                    <path class="{{ $i % 2 ? 'paper' : 'ink' }}" d="{{ $seg($i) }}"/>
                @endforeach
                <circle class="line" cx="198" cy="60" r="34" fill="none"/>
            </g>
            <circle class="gold" cx="198" cy="60" r="5"/>
            <path class="gold" d="M192 20 L204 20 L198 30 Z"/>
        </g>
    @endif
</svg>
