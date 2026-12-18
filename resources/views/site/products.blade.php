<x-layouts.site :title="__('web.products.title')" page="products">
    <section class="page-hero t-light sheet" data-theme="light" aria-labelledby="pr-h">
        <div class="wrap page-hero__grid">
            <div class="head">
                <p class="eyebrow" data-enter>{{ __('web.products.eyebrow') }}</p>
                <h1 class="display" id="pr-h" data-enter>{{ __('web.products.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.products.lede') }}</p>
            </div>
            {{-- Exploded view: print, chip and antenna, back --}}
            <div class="page-hero__art" data-explode>
                @include('site.partials.iso-card')
            </div>
        </div>
    </section>

    <section class="section t-mist" data-theme="light" aria-labelledby="pv-h">
        <div class="wrap">
            <div class="head">
                <p class="eyebrow">{{ __('web.products.choose') }}</p>
                <h2 class="h2" id="pv-h">{{ __('web.products.viewer_title') }}</h2>
            </div>
            <div class="viewer mt-3" data-viewer>
                <div class="viewer__stage">
                    <div class="viewer__item" data-item="black">
                        <svg viewBox="0 0 440 300" aria-hidden="true"><ellipse cx="220" cy="292" rx="170" ry="6" fill="rgba(20,18,19,.16)" style="filter:blur(6px)"/><use href="#card-black" x="20" y="24" width="400" height="252"/></svg>
                    </div>
                    <div class="viewer__item" data-item="white" hidden>
                        <svg viewBox="0 0 440 300" aria-hidden="true"><ellipse cx="220" cy="292" rx="170" ry="6" fill="rgba(20,18,19,.12)" style="filter:blur(6px)"/><use href="#card-white" x="20" y="24" width="400" height="252"/></svg>
                    </div>
                    <div class="viewer__item" data-item="stand" hidden>
                        <div class="st3" role="img" aria-label="{{ __('web.products.stand_label') }}" data-stand-art>
                            <div class="st3__obj" data-st3>
                                <div class="st3__shadow"></div>
                                <div class="st3__base"><i class="st3__base-edge"></i></div>
                                <div class="st3__panel">
                                    <i class="st3__edge st3__edge--l"></i><i class="st3__edge st3__edge--t"></i>
                                    <div class="st3__face">
                                        <div class="st3__logo">
                                            <span class="st3__empty" data-logo-empty>{{ __('web.products.your_logo') }}</span>
                                            <img data-logo-img alt="" hidden>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="viewer__text">
                    <div class="seg" role="group" aria-label="{{ __('web.products.choose') }}" data-seg>
                        <span class="seg__thumb" aria-hidden="true"></span>
                        <button type="button" aria-pressed="true" data-pick="black">{{ __('web.home.black') }}</button>
                        <button type="button" aria-pressed="false" data-pick="white">{{ __('web.home.white') }}</button>
                        <button type="button" aria-pressed="false" data-pick="stand">{{ __('web.home.stand') }}</button>
                    </div>
                    <div aria-live="polite">
                        <div data-copy="black">
                            <h3 class="h3">{{ __('web.home.black') }}</h3>
                            <p class="mt-1 muted">{{ __('web.products.black_p') }}</p>
                        </div>
                        <div data-copy="white" hidden>
                            <h3 class="h3">{{ __('web.home.white') }}</h3>
                            <p class="mt-1 muted">{{ __('web.products.white_p') }}</p>
                        </div>
                        <div data-copy="stand" hidden>
                            <h3 class="h3">{{ __('web.home.stand') }}</h3>
                            <p class="mt-1 muted">{{ __('web.products.stand_p') }}</p>
                            <div class="logo-up">
                                <label class="btn btn--ghost btn--sm">
                                    <input class="sr-only" type="file" accept="image/png, image/jpeg, image/svg+xml, image/webp" data-logo-input>
                                    <span>{{ __('web.products.add_logo') }}</span>
                                </label>
                                <button class="btn btn--ghost btn--sm" type="button" data-logo-clear hidden>{{ __('web.products.remove_logo') }}</button>
                                <p class="fine muted" data-logo-note aria-live="polite">{{ __('web.products.logo_note') }}</p>
                            </div>
                        </div>
                    </div>
                    <span class="addr"><b>/c/7Q4N</b><span>{{ __('web.products.one_address') }}</span></span>
                </div>
            </div>
        </div>
    </section>

    <section class="section t-light" data-theme="light" aria-labelledby="sp-h">
        <div class="wrap two">
            <div>
                <h2 class="h2" id="sp-h">{{ __('web.products.specs') }}</h2>
                <p class="fine maxw-30">{{ __('web.products.specs_note') }}</p>
            </div>
            <dl class="specs">
                @foreach (__('web.products.spec') as [$k, $v])
                    <div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    @include('site._cta', ['second' => ['site.how', 'web.see_how']])
</x-layouts.site>
