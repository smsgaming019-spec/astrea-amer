{{-- Simulated public page with live overlays. Driven by demo.js; nothing is sent anywhere. --}}
@include('site.demo._head')
<p class="ps-tagline">{{ $demo['business']['tagline'] }}</p>
<section class="ps-event" data-event hidden>
    <p class="ps-eyebrow">{{ $demo['event']['type'] }}</p>
    <h3 class="ps-h">{{ $demo['event']['name'] }}</h3>
    <p class="ps-meta">{{ $demo['event']['banner'] }}</p>
    <ul class="ps-deals">@foreach ($demo['event']['deals'] as [$v, $d])<li><b><bdi>{{ $v }}</bdi></b> {{ $d }}</li>@endforeach</ul>
    <p class="ps-fine">{{ __('demo.marketing.ends_in') }} <b data-countdown dir="ltr"></b></p>
</section>
<ul class="ps-links" data-links>@foreach ($demo['links'] as $l)<li><a href="#" data-noop>{{ $l }}</a></li>@endforeach</ul>
<section class="ps-offers" aria-label="{{ __('demo.marketing.offers') }}">
    <p class="ps-label">{{ __('demo.marketing.offers') }}</p>
    <div class="ps-track" data-track></div>
    <div class="ps-dots" data-dots></div>
</section>
<p class="ps-foot">{{ __('page.public.powered') }}</p>
