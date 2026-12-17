{{-- Inner-page hero: eyebrow, headline, lede on ink. --}}
<section class="page-hero" data-theme="dark">
    <svg class="ascent" viewBox="0 0 800 400" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        @for ($i = 0; $i < 6; $i++)<line x1="{{ 200 + $i * 120 }}" y1="400" x2="{{ 200 + $i * 120 + 260 }}" y2="0" />@endfor
    </svg>
    <div class="wrap">
        <p class="eyebrow" data-reveal>{{ $eyebrow }}</p>
        <h1 class="display display--md" data-split>{{ $headline }}</h1>
        @isset($lede)<p class="lede" data-reveal>{{ $lede }}</p>@endisset
    </div>
</section>
