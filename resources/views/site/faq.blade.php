<x-layouts.site :title="__('site.faq.title').' — ASTREA'" page="faq">
    @include('site._hero', ['eyebrow' => __('site.faq.eyebrow'), 'headline' => __('site.faq.headline')])

    <section class="faq" data-theme="light">
        <div class="wrap faq__wrap">
            @foreach (__('site.faq.items') as $item)
                <details class="faq__item" data-reveal>
                    <summary><span>{{ $item['q'] }}</span><i aria-hidden="true"></i></summary>
                    <p>{{ $item['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>

    @include('site._cta')
</x-layouts.site>
