<x-layouts.site :title="__('web.about.title')" page="about">
    <section class="page-hero section--screen t-ink sheet" data-theme="dark" aria-labelledby="ab-h">
        <div class="wrap">
            <div class="head" style="max-width:62rem">
                <p class="eyebrow" data-enter>{{ __('web.about.eyebrow') }}</p>
                <h1 class="display" id="ab-h" data-enter>{{ __('web.about.headline') }}</h1>
                <p class="lede" data-enter style="max-width:52ch">{{ __('web.about.lede') }}</p>
            </div>
        </div>
    </section>

    <section class="section t-ink t-deep" data-theme="dark" aria-labelledby="mk-h">
        <div class="wrap two" style="align-items:center">
            <div>
                <p class="eyebrow">{{ __('web.about.mark_eyebrow') }}</p>
                <h2 class="h2" id="mk-h">{{ __('web.about.mark_title') }}</h2>
                <p class="lede">{{ __('web.about.mark_lede') }}</p>
            </div>
            <div class="markart" data-markart>
                <svg viewBox="0 0 560 560" role="img" aria-labelledby="ma-t">
                    <title id="ma-t">{{ __('web.about.mark_art') }}</title>
                    <g data-mark-wrap><use href="#mark" x="40" y="40" width="480" height="480" color="#141213"/></g>
                    {{-- construction guides, drawn over the untouched mark --}}
                    <circle cx="278" cy="99" r="14" fill="none" stroke="#c39956" stroke-width="1.25" data-guide/>
                    <path d="M278 85V48H340" fill="none" stroke="#8a6a32" stroke-width="1" data-guide/>
                    <text x="348" y="52" class="sc-label" data-guide-label>{{ __('web.about.peak') }}</text>
                    <path d="M47 461L278 99L512 461" fill="none" stroke="#c39956" stroke-width="1" stroke-dasharray="4 5"/>
                    <path d="M113 406C230 300 380 262 480 253" fill="none" stroke="#c39956" stroke-width="1.25" data-guide/>
                    <path d="M480 253H530V214" fill="none" stroke="#8a6a32" stroke-width="1" data-guide/>
                    <text x="530" y="202" text-anchor="end" class="sc-label" data-guide-label>{{ __('web.about.pen') }}</text>
                    <path d="M512 461H540V500" fill="none" stroke="#8a6a32" stroke-width="1" data-guide/>
                    <text x="540" y="518" text-anchor="end" class="sc-label" data-guide-label>{{ __('web.about.pointer') }}</text>
                </svg>
            </div>
        </div>
    </section>

    <section class="section t-ink" data-theme="dark" aria-labelledby="vl-h">
        <div class="wrap">
            <h2 class="h2" id="vl-h">{{ __('web.about.values_title') }}</h2>
            <div class="values">
                @foreach (__('web.about.values') as [$h, $p])
                    <div class="value"><h3>{{ $h }}</h3><p>{{ $p }}</p></div>
                @endforeach
            </div>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
