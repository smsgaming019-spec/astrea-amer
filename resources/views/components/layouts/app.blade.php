<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'ASTREA' }} — ASTREA</title>
    <x-brand.head />
    {{-- Phase 1: functional screens only. Real design system comes in later phases. --}}
    <style>
        :root { --ink:#000; --paper:#fff; --muted:#5c5c5c; --line:#d9d9d9; --accent:#d6001c; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif; color:var(--ink); background:var(--paper); }
        main { max-width: 26rem; margin: 0 auto; padding: 1rem 1rem 3rem; }
        main.wide { max-width: 48rem; }
        /* Official logo: transparent white artwork, shown directly on the black brand band (no box of its own). */
        .brand-band { background:var(--ink); color:var(--paper); }
        .brand-band-inner { max-width:26rem; margin:0 auto; padding:1.5rem 1rem; display:flex; justify-content:space-between; align-items:center; }
        .wide-band .brand-band-inner { max-width:48rem; }
        .brand-band button.link { color:var(--paper); }
        .brand-mark { display:inline-flex; }
        .brand-mark img { display:block; width:4.5rem; height:auto; }
        @keyframes brand-breathe { 0%,100% { opacity:1; } 50% { opacity:.55; } }
        html[data-busy] .brand-mark { animation: brand-breathe 1.6s cubic-bezier(.4,0,.2,1) infinite; }
        @media (prefers-reduced-motion: reduce) { html[data-busy] .brand-mark { animation:none; } }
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
        code { font-size: .9rem; }
    </style>
</head>
<body>
<header class="brand-band {{ $wide ?? false ? 'wide-band' : '' }}">
    <div class="brand-band-inner">
        <x-brand.logo />
        <form method="POST" action="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
            @csrf
            <button type="submit" class="link" style="margin:0">{{ __('astrea.language') }}</button>
        </form>
    </div>
</header>
<main class="{{ $wide ?? false ? 'wide' : '' }}">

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
        if (msg && !window.confirm(msg)) { e.preventDefault(); if (b) { b.disabled = false; b.textContent = b.dataset.label; } return; }
        document.documentElement.dataset.busy = '1'; // the logo tile breathes while sending
    }, true);
    window.addEventListener('pageshow', function (e) { if (e.persisted) { delete document.documentElement.dataset.busy; } });
</script>
</body>
</html>
