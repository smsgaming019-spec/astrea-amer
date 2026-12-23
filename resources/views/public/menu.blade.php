@php $c = $look['colors']; $ar = app()->getLocale() === 'ar'; $other = $ar ? 'en' : 'ar'; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $ar ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ __('menu.public.title') }} — {{ $business->label }}</title>
    <meta name="theme-color" content="{{ $c['background'] }}">
    <link rel="icon" href="{{ $logo ? route('media.show', $logo) : asset('favicon.ico') }}">
    @vite(['resources/css/page.css'])
    <style>:root { --bg: {{ $c['background'] }}; --fg: {{ $c['text'] }}; --ac: {{ $c['accent'] }}; }</style>
</head>
<body class="font-{{ $look['font'] }} menu-page">
    <nav class="top menu-top" aria-label="{{ __('page.public.language') }}">
        <a href="{{ route('page.show', ['slug' => $business->slug, 'lang' => app()->getLocale(), 'src' => 'test']) }}">{{ $business->label }}</a>
        <a href="{{ route('menu.show', ['slug' => $business->slug, 'lang' => $other]) }}" hreflang="{{ $other }}" lang="{{ $other }}">{{ $other === 'ar' ? 'العربية' : 'English' }}</a>
    </nav>
    <main class="wrap astrea-w">
        <h1>{{ __('menu.public.title') }}</h1>
        @if ($menu->count() > 1)
            <nav class="menu-tabs" aria-label="{{ __('menu.public.sections') }}">
                @foreach ($menu as $category)<a href="#section-{{ $category->id }}">{{ $category->label }}</a>@endforeach
            </nav>
        @endif
        @foreach ($menu as $category)
            <section class="menu-section" id="section-{{ $category->id }}" aria-labelledby="mh-{{ $category->id }}">
                <h2 id="mh-{{ $category->id }}">{{ $category->label }}</h2>
                @include('public._menu-items', ['items' => $category->items])
            </section>
        @endforeach
        <p class="foot">{{ __('page.public.powered') }}</p>
    </main>
</body>
</html>
