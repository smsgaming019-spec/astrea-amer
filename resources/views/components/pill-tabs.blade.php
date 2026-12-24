{{-- One row of choices: tabs = [[label, url, on], …]. --}}
@props(['label', 'tabs'])
<nav {{ $attributes->merge(['class' => 'pill-tabs']) }} aria-label="{{ $label }}">
    <ul role="list">
        @foreach ($tabs as [$text, $url, $on])<li><a href="{{ $url }}" @class(['is-on' => $on]) @if ($on) aria-current="page" @endif>{{ $text }}</a></li>@endforeach
    </ul>
</nav>
