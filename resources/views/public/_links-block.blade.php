{{-- The ASTREA links block placed inside an UPLOADED design: the links the design has no button for. --}}
<div class="astrea-w astrea-w--links" id="astrea-w-links" data-astrea-widget="links" lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <section class="astrea-links" aria-labelledby="astrea-links-title">
        {{-- Not an h2: an uploaded design often styles every h2 (lines, sizes); a heading role keeps it accessible. --}}
        <p id="astrea-links-title" class="astrea-links__title" role="heading" aria-level="2">{{ __('page.stay_connected') }}</p>
        @include('public._links', ['links' => $links, 'preview' => $preview])
    </section>
</div>
