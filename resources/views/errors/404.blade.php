<x-layouts.site :title="__('web.notfound.title')" page="404">
    <section class="nf t-light sheet" data-theme="light" aria-labelledby="nf-h">
        <div>
            <svg viewBox="0 0 420 180" aria-hidden="true" data-enter>
                <use href="#card-black" x="0" y="20" width="220" height="139"/>
                <path d="M232 89q8 20 0 40M244 79q13 30 0 60M256 69q18 40 0 80" fill="none" stroke="#d6001c" stroke-width="3" stroke-linecap="round" opacity=".25"/>
                <path d="M290 60h120M290 90h80M290 120h100" stroke="#e2e0dc" stroke-width="10" stroke-linecap="round"/>
                <text x="290" y="170" class="sc-label">/c/????</text>
            </svg>
            <p class="eyebrow" data-enter>404</p>
            <h1 class="h2 mt-1" id="nf-h" data-enter>{{ __('web.notfound.headline') }}</h1>
            <p class="lede mt-1" data-enter style="margin-inline:auto">{{ __('web.notfound.lede') }}</p>
            <div class="btn-row mt-2" data-enter style="justify-content:center"><a class="btn" href="{{ site_url('site.home') }}">{{ __('web.notfound.home') }}</a></div>
        </div>
    </section>
</x-layouts.site>
