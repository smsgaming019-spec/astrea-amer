<x-layouts.site :title="__('web.contact.title')" page="contact">
    <section class="page-hero t-light sheet" data-theme="light" aria-labelledby="ct-h" style="min-height:100svh">
        <div class="wrap page-hero__grid" style="align-items:start">
            <div class="head">
                <p class="eyebrow" data-enter>{{ __('web.contact.eyebrow') }}</p>
                <h1 class="display" id="ct-h" data-enter>{{ __('web.contact.headline') }}</h1>
                <p class="lede" data-enter>{{ __('web.contact.lede') }}</p>
            </div>
            <div style="display:grid;gap:.75rem">
                {{-- Contact details come only from config (ASTREA_CONTACT_EMAIL / ASTREA_CONTACT_PHONE). --}}
                @if ($email || $phone)
                    <div class="pending" data-enter>
                        <p class="h4">{{ __('web.contact.reach') }}</p>
                        <dl class="pending__rows">
                            @if ($email)<div><dt>{{ __('web.contact.email') }}</dt><dd><a class="link" href="mailto:{{ $email }}" dir="ltr">{{ $email }}</a></dd></div>@endif
                            @if ($phone)<div><dt>{{ __('web.contact.phone') }}</dt><dd><a class="link" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" dir="ltr">{{ $phone }}</a></dd></div>@endif
                        </dl>
                    </div>
                @else
                    <div class="pending" data-enter role="status">
                        <span class="tag">{{ __('web.contact.pending_tag') }}</span>
                        <p class="h4">{{ __('web.contact.pending') }}</p>
                        <dl class="pending__rows">
                            <div><dt>{{ __('web.contact.email') }}</dt><dd>—</dd></div>
                            <div><dt>{{ __('web.contact.phone') }}</dt><dd>—</dd></div>
                        </dl>
                    </div>
                @endif
                <div class="pending" data-enter>
                    <h2 class="h4">{{ __('web.contact.ready_title') }}</h2>
                    <ul class="ticks">
                        @foreach (__('web.contact.ready') as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
                <div class="pending" data-enter style="grid-template-columns:1fr auto;align-items:center">
                    <p class="h4">{{ __('web.contact.already') }}</p>
                    <a class="btn" href="{{ route('login') }}">{{ __('web.sign_in') }}</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.site>
