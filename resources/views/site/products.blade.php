<x-layouts.site :title="__('site.products.title').' — ASTREA'" page="products">
    @include('site._hero', ['eyebrow' => __('site.products.eyebrow'), 'headline' => __('site.products.headline'), 'lede' => __('site.products.lede')])

    <section class="viewer" data-theme="dark" data-viewer>
        <div class="wrap viewer__grid">
            <div class="viewer__stage stage" data-three="viewer" aria-hidden="true">
                <x-site.card tone="black" :qr="$cardQr" class="stage__fallback" data-fallback="black" />
                <x-site.card tone="white" :qr="$cardQr" class="stage__fallback" data-fallback="white" hidden />
                <div class="pstand stage__fallback" data-fallback="stand" hidden><x-site.card tone="white" :qr="$cardQr" /></div>
                <span class="stage__loading">{{ __('site.loading_3d') }}</span>
                <span class="viewer__hint">{{ __('site.drag') }}</span>
            </div>
            <div class="viewer__panel">
                <p class="eyebrow">{{ __('site.products.viewer_label') }}</p>
                <div class="viewer__tabs" role="tablist" aria-label="{{ __('site.products.viewer_label') }}">
                    @foreach (__('site.products.items') as $key => $item)
                        <button type="button" role="tab" class="viewer__tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" aria-controls="item-{{ $key }}" data-model="{{ $key }}">{{ $item['name'] }}</button>
                    @endforeach
                </div>
                @foreach (__('site.products.items') as $key => $item)
                    <div class="viewer__text" role="tabpanel" id="item-{{ $key }}" @unless($loop->first) hidden @endunless>
                        <h2 class="h3">{{ $item['name'] }}</h2>
                        <p>{{ $item['text'] }}</p>
                    </div>
                @endforeach
                <p class="fine">{{ __('site.products.note') }}</p>
            </div>
        </div>
    </section>

    <section class="specs" data-theme="light">
        <div class="wrap specs__grid">
            <h2 class="h2" data-split>{{ __('site.products.specs_title') }}</h2>
            <dl class="specs__list">
                @foreach (__('site.products.specs') as $s)
                    <div data-reveal><dt>{{ $s['k'] }}</dt><dd>{{ $s['v'] }}</dd></div>
                @endforeach
            </dl>
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
