{{--
    The page's links, one structure everywhere (owner model 2026-12-23): icon in a small square, the link
    name, one short line under it, an arrow. Colours always come from the page (--bg / --fg / --ac), never a
    fixed style. Used on the built-in page and, wrapped in .astrea-w, inside uploaded designs.
    $links: visible PageLink models in order. $preview: open the real address instead of the tracked one.
--}}
<ul class="links">
    @foreach ($links as $i => $link)
        <li style="--i: {{ $i }}">
            <a href="{{ $preview ? $link->url : route('track.link', $link->id) }}" target="_blank" rel="noopener noreferrer nofollow">
                @php $icon = $link->icon ?: $link->type; @endphp
                @if ($icon !== 'none')<span class="link-ico" aria-hidden="true">@include('public._icon', ['icon' => $icon])</span>@endif
                <span class="link-text">
                    <span class="link-label">{{ $link->label() }}</span>
                    <span class="link-note" dir="auto">{{ $link->note() }}</span>
                </span>
                <svg class="link-go" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 16L16 8M9 8h7v7"/></svg>
            </a>
        </li>
    @endforeach
</ul>
