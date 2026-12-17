<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'ASTREA' }} — ASTREA</title>
    <x-brand.head />
    @vite(['resources/css/app.css'])
</head>
{{-- Sign-in, password and renewal screens. Ink panel with the gold mark; the form sits on white. --}}
<body class="auth">
<div class="auth-grid">
    <aside class="auth-panel" aria-hidden="true">
        <x-brand.logo class="auth-logo" />
        {{-- Brand Book supporting graphics: hairlines at the legs' 57° angle, one arc over a baseline. --}}
        <svg class="auth-lines" viewBox="0 0 400 600" preserveAspectRatio="xMidYMid slice" focusable="false">
            @for ($i = 0; $i < 9; $i++)
                <line x1="{{ -260 + $i * 70 }}" y1="600" x2="{{ -260 + $i * 70 + 390 }}" y2="0" style="--d: {{ $i * 90 }}ms" />
            @endfor
        </svg>
        <div class="auth-statement">
            <svg class="auth-arc" viewBox="0 0 240 40" focusable="false"><path d="M2 36 Q 120 -6 238 12" /><line x1="0" y1="39" x2="240" y2="39" /></svg>
            <p>{{ __('astrea.auth_statement') }}</p>
        </div>
    </aside>

    <div class="auth-main">
        <header class="auth-top">
            <x-brand.logo variant="symbol" tone="ink" class="auth-top-logo" />
            <form method="POST" action="{{ route('locale', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                @csrf
                <button type="submit" class="link">{{ __('astrea.language') }}</button>
            </form>
        </header>

        <main @class(['auth-content', 'auth-content--wide' => $wide ?? false])>
            <p class="section-label">ASTREA</p>
            <h1>{{ $title ?? '' }}</h1>
            <p class="purpose">{{ $purpose ?? '' }}</p>

            @if (session('status'))
                <div class="status" role="status">{{ session('status') }}</div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
<script>
    // Loading state: disable submit buttons while a form is sending (prevents double submits).
    document.addEventListener('submit', function (e) {
        var b = e.target.querySelector('button[type=submit]');
        var msg = e.target.dataset.confirm;
        if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
        if (b) { b.disabled = true; b.dataset.label = b.textContent; b.textContent = @json(__('astrea.loading')); }
        document.documentElement.dataset.busy = '1'; // the logo's wrapper breathes while sending
    }, true);
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            delete document.documentElement.dataset.busy;
            document.querySelectorAll('button[disabled][data-label]').forEach(function (b) { b.disabled = false; b.textContent = b.dataset.label; });
        }
    });
</script>
</body>
</html>
