{{-- Privacy policy and terms of use: one layout, text in lang/*/web.php ('legal'). --}}
@php($t = 'web.legal.'.$doc)
<x-layouts.site :title="__($t.'.title')" :page="$doc">
    <section class="page-hero t-ink sheet" data-theme="dark" aria-labelledby="lg-h">
        <div class="wrap legal">
            <div class="legal__head">
                <p class="eyebrow" data-enter>{{ __($t.'.eyebrow') }}</p>
                <h1 class="display" id="lg-h" data-enter>{{ __($t.'.headline') }}</h1>
                <p class="lede" data-enter>{{ __($t.'.lede') }}</p>
                <p class="legal__date" data-enter>{{ __('web.legal.updated', ['date' => __('web.legal.date')]) }}</p>
                <nav class="legal__toc" aria-label="{{ __('web.legal.contents') }}" data-enter>
                    <ol>
                        @foreach (__($t.'.sections') as $i => [$h])
                            <li><a href="#s{{ $i + 1 }}">{{ $h }}</a></li>
                        @endforeach
                    </ol>
                </nav>
            </div>
            <div class="legal__body">
                @foreach (__($t.'.sections') as $i => [$h, $paras])
                    <section id="s{{ $i + 1 }}" aria-labelledby="s{{ $i + 1 }}-h">
                        <h2 id="s{{ $i + 1 }}-h"><span class="legal__n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>{{ $h }}</h2>
                        @foreach ($paras as $p)
                            <p>{{ $p }}</p>
                        @endforeach
                    </section>
                @endforeach
                <p class="legal__write">
                    @if ($email)
                        {!! __('web.legal.write', ['email' => '<a class="link" href="mailto:'.e($email).'">'.e($email).'</a>']) !!}
                    @else
                        {{ __('web.legal.write_pending') }}
                    @endif
                    <a class="link" href="{{ site_url('site.contact') }}"><span>{{ __('web.nav.contact') }}</span><svg class="i-arrow" aria-hidden="true"><use href="#i-arrow"/></svg></a>
                </p>
            </div>
        </div>
    </section>
</x-layouts.site>
