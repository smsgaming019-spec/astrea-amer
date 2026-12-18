<x-layouts.site :title="__('web.faq.title')" page="faq">
    <section class="page-hero t-light sheet" data-theme="light" aria-labelledby="fq-h" style="min-height:100svh">
        <div class="wrap page-hero__grid" style="align-items:start">
            <div class="head" style="position:sticky;top:calc(var(--nav-h) + 2rem)">
                <p class="eyebrow" data-enter>{{ __('web.faq.eyebrow') }}</p>
                <h1 class="display" id="fq-h" data-enter>{{ __('web.faq.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.faq.lede') }}</p>
                <p data-enter><a class="link" href="{{ site_url('site.contact') }}"><span>{{ __('web.talk') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
            </div>
            <div>
                @foreach (__('web.faq.items') as [$q, $a])
                    <details class="disc"><summary><span>{{ $q }}</span><span class="disc__icon" aria-hidden="true"></span></summary><div class="disc__body"><p>{{ $a }}</p></div></details>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.site>
