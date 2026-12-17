<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'ASTREA' }} — ASTREA</title>
    {{-- Phase 1: functional screens only. Real design system comes in later phases. --}}
    <style>
        :root { --ink:#000; --paper:#fff; --muted:#5c5c5c; --line:#d9d9d9; --accent:#d6001c; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif; color:var(--ink); background:var(--paper); }
        main { max-width: 26rem; margin: 0 auto; padding: 3rem 1rem; }
        main.wide { max-width: 48rem; }
        .brand { letter-spacing: .5em; font-weight: 600; font-size: .9rem; }
        .brand small { display:block; letter-spacing: normal; font-weight: 400; color: var(--muted); font-size: .7rem; margin-top: .25rem; }
        h1 { font-size: 1.75rem; margin: 2.5rem 0 .25rem; }
        .purpose { color: var(--muted); margin: 0 0 2rem; }
        label { display:block; font-size:.85rem; margin: 1rem 0 .35rem; }
        input[type=email], input[type=password], input[type=text] { width:100%; padding:.7rem; border:1px solid var(--ink); border-radius:0; font-size:1rem; }
        .check { display:flex; gap:.5rem; align-items:center; margin-top:1rem; }
        button { margin-top:1.5rem; padding:.75rem 1.25rem; background:var(--ink); color:var(--paper); border:0; font-size:1rem; cursor:pointer; }
        button.link { background:none; color:var(--ink); padding:0; text-decoration:underline; }
        button[disabled] { opacity:.5; }
        a { color: var(--ink); }
        .error { color: var(--accent); font-size:.85rem; margin:.35rem 0 0; }
        .status { border-inline-start: 2px solid var(--ink); padding: .5rem .75rem; margin-bottom: 1.5rem; }
        .hint { color: var(--muted); font-size: .8rem; }
        .row { display:flex; justify-content:space-between; align-items:center; gap:1rem; margin-top:1.5rem; }
        header { display:flex; justify-content:space-between; align-items:flex-start; }
        code { font-size: .9rem; }
    </style>
</head>
<body>
<main class="{{ $wide ?? false ? 'wide' : '' }}">
    <header>
        <div class="brand" aria-label="ASTREA">{{ __('astrea.brand_placeholder') }}<small>{{ __('astrea.brand_placeholder_note') }}</small></div>
        <form method="POST" action="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
            @csrf
            <button type="submit" class="link" style="margin:0">{{ __('astrea.language') }}</button>
        </form>
    </header>

    <h1>{{ $title ?? '' }}</h1>
    <p class="purpose">{{ $purpose ?? '' }}</p>

    @if (session('status'))
        <div class="status" role="status">{{ session('status') }}</div>
    @endif

    {{ $slot }}
</main>
<script>
    // Loading state: disable submit buttons while a form is sending (prevents double submits).
    document.addEventListener('submit', function (e) {
        var b = e.target.querySelector('button[type=submit]');
        if (b) { b.disabled = true; b.dataset.label = b.textContent; b.textContent = @json(__('astrea.loading')); }
        var msg = e.target.dataset.confirm;
        if (msg && !window.confirm(msg)) { e.preventDefault(); if (b) { b.disabled = false; b.textContent = b.dataset.label; } }
    }, true);
</script>
</body>
</html>
