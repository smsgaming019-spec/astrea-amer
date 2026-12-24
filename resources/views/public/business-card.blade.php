{{-- The business card screen: the uploaded design fills the phone, inside the sandbox (no access to the platform). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $business->label }}</title>
    <link rel="icon" href="{{ $logo ? route('media.show', $logo) : asset('favicon.ico') }}">
    @vite(['resources/css/page.css'])
</head>
<body>
    <iframe class="sandbox" src="{{ $embedUrl }}" title="{{ $business->label }}" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer"></iframe>
</body>
</html>
