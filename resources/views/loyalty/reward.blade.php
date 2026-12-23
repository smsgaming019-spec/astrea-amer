<x-loyalty-layout :business="$business" :colors="$colors" :logo="$logo" :title="__('loyalty.public.reward_title')">
    @php $decided = $reward->status !== 'awaiting_choice'; @endphp
    @if ($decided)
        <h1>{{ __('loyalty.public.reward_title') }}</h1>
    @else
        {{-- The seventh point: the seven stamps jump once, then the customer chooses. --}}
        <h1 class="congrats">{{ __('loyalty.public.congrats', ['name' => $customer->name]) }}</h1>
        <div class="stamps stamps--party" aria-hidden="true">@for ($i = 1; $i <= 7; $i++)<span class="stamp is-on" style="--i:{{ $i }}">{{ $i === 7 ? '★' : $i }}</span>@endfor</div>
    @endif

    @if ($decided)
        <div class="prize-result" role="status">
            <p class="prize-name">{{ $reward->prize?->label }}</p>
            @if ($reward->code)
                <p class="hint">{{ __('loyalty.public.code_hint') }}</p>
                <p class="code" dir="ltr">{{ $reward->code->code }}</p>
            @endif
        </div>
        <p class="alt"><a href="{{ route('loyalty.show', $business->slug) }}">{{ __('loyalty.public.back') }}</a></p>
    @elseif ($games === [] || $prizes->isEmpty())
        <p class="intro">{{ __('loyalty.public.no_prizes') }}</p>
        <p class="alt"><a href="{{ route('loyalty.show', $business->slug) }}">{{ __('loyalty.public.back') }}</a></p>
    @else
        <p class="intro">{{ __('loyalty.public.choose_game') }}</p>
        <div class="game" data-game data-url="{{ route('loyalty.play', $business->slug) }}" data-error="{{ __('loyalty.public.play_error') }}">
            <div class="choices" data-choices>
                @foreach ($games as $g)
                    <form method="POST" action="{{ route('loyalty.play', $business->slug) }}">
                        @csrf<input type="hidden" name="game" value="{{ $g }}">
                        <button type="submit" class="choice" data-choose="{{ $g }}"><span class="choice-icon choice-icon--{{ $g }}" aria-hidden="true"></span>{{ __('loyalty.public.game.'.$g) }}</button>
                    </form>
                @endforeach
            </div>

            <div class="wheel-wrap" data-wheel hidden>
                <svg viewBox="-110 -110 220 220" class="wheel" data-wheel-disc aria-hidden="true">
                    @php $n = $prizes->count(); @endphp
                    @foreach ($prizes as $i => $p)
                        @php
                            $a0 = ($i / $n) * 2 * M_PI - M_PI / 2; $a1 = (($i + 1) / $n) * 2 * M_PI - M_PI / 2; $mid = ($a0 + $a1) / 2;
                            $large = ($a1 - $a0) > M_PI ? 1 : 0;
                        @endphp
                        <path data-seg="{{ $p->id }}" data-index="{{ $i }}" d="M0 0 L{{ round(100 * cos($a0), 2) }} {{ round(100 * sin($a0), 2) }} A100 100 0 {{ $large }} 1 {{ round(100 * cos($a1), 2) }} {{ round(100 * sin($a1), 2) }} Z" class="{{ $i % 2 ? 'seg-b' : 'seg-a' }}" />
                        <text x="{{ round(62 * cos($mid), 2) }}" y="{{ round(62 * sin($mid), 2) }}" transform="rotate({{ round(rad2deg($mid) + 90, 2) }} {{ round(62 * cos($mid), 2) }} {{ round(62 * sin($mid), 2) }})" text-anchor="middle" dominant-baseline="middle" class="seg-label">{{ \Illuminate\Support\Str::limit($p->label, 14) }}</text>
                    @endforeach
                    <circle r="14" class="hub" />
                </svg>
                <span class="pointer" aria-hidden="true"></span>
            </div>

            <div class="scratch-wrap" data-scratch hidden>
                <div class="scratch-under"><p class="prize-name" data-scratch-prize></p></div>
                <canvas class="scratch-cover" data-scratch-cover aria-hidden="true"></canvas>
                <p class="hint" data-scratch-hint>{{ __('loyalty.public.scratch_hint') }}</p>
            </div>

            <div class="prize-result" data-result hidden role="status" aria-live="polite">
                <p class="prize-name" data-prize></p>
                <p class="hint" data-code-hint hidden>{{ __('loyalty.public.code_hint') }}</p>
                <p class="code" data-code dir="ltr" hidden></p>
                <p class="alt"><a href="{{ route('loyalty.show', $business->slug) }}">{{ __('loyalty.public.back') }}</a></p>
            </div>
        </div>
        <p class="fine">{{ __('loyalty.public.fair') }}</p>
    @endif
</x-loyalty-layout>
