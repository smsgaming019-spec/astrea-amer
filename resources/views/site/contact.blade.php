<x-layouts.site :title="__('site.contact.title').' — ASTREA'" page="contact">
    @include('site._hero', ['eyebrow' => __('site.contact.eyebrow'), 'headline' => __('site.contact.headline'), 'lede' => __('site.contact.lede')])

    <section class="contact" data-theme="light">
        <div class="wrap contact__grid">
            @if ($email || $phone)
                <dl class="contact__list">
                    @if ($email)<div data-reveal><dt>{{ __('site.contact.email') }}</dt><dd><a href="mailto:{{ $email }}" class="big-link">{{ $email }}</a></dd></div>@endif
                    @if ($phone)<div data-reveal><dt>{{ __('site.contact.phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="big-link" dir="ltr">{{ $phone }}</a></dd></div>@endif
                </dl>
            @else
                <p class="lede lede--ink" data-reveal>{{ __('site.contact.pending') }}</p>
            @endif
            <div class="contact__clients" data-reveal>
                <p class="eyebrow eyebrow--ink">{{ __('site.contact.clients') }}</p>
                <a href="{{ route('login') }}" class="btn-site btn-site--ink magnetic" data-magnetic><span>{{ __('site.sign_in') }}</span></a>
            </div>
        </div>
    </section>
</x-layouts.site>
