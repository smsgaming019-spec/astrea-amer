@props(['label', 'groups'])
{{-- The one dashboard menu (owner choice 2026-12-23, tiles): same on every screen size, Super Admin and business owner.
     groups: heading ('' = none) => list of [url, name, count, icon, is current]. Keep it outside any blurred bar. --}}
<div class="nav-backdrop" data-nav-close aria-hidden="true"></div>
<nav id="tile-menu" class="tile-menu hidden" aria-label="{{ $label }}">
    <div class="nav-head"><span class="nav-head__title">{{ __('admin.menu') }}</span><button type="button" class="nav-close" data-nav-close>{{ __('admin.close_menu') }} <span aria-hidden="true">✕</span></button></div>
    @foreach ($groups as $heading => $items)
        @if ($heading)<p class="section-label chrome-label px-3 mt-5 mb-1.5">{{ $heading }}</p>@endif
        <ul>
            @foreach ($items as [$url, $name, $count, $icon, $active])
                <li><a href="{{ $url }}" @class(['chrome-link', 'is-on' => $active]) @if($active) aria-current="page" @endif>
                    <span class="min-w-0"><x-icon :name="$icon" /><span>{{ $name }}</span></span>
                    @if ($count)<span class="chrome-count">{{ $count }}</span>@endif
                </a></li>
            @endforeach
        </ul>
    @endforeach
</nav>
