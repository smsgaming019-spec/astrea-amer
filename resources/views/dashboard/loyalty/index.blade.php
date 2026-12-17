<x-layouts.owner :title="__('loyalty.owner.title')" :purpose="__('loyalty.owner.purpose')">
    @include('dashboard.loyalty._nav')

    <section aria-label="{{ __('loyalty.owner.figures') }}" class="grid grid-cols-2 md:grid-cols-5 border-t border-ink">
        @foreach (['customers', 'today', 'waiting', 'unredeemed', 'flags'] as $k)
            <div class="py-6 pe-4 border-b border-rule md:border-b-0">
                <span class="figure block">{{ $stats[$k] }}</span>
                <span class="block mt-2 text-[12px] text-mute">{{ __('loyalty.owner.stat.'.$k) }}</span>
            </div>
        @endforeach
    </section>

    @if (! $prizesOk && auth()->user()->hasBusinessPermission('prizes.manage'))
        <div class="flash flash-error mt-8" role="alert">{{ __('loyalty.owner.prizes_not_ready') }} <a href="{{ route('dashboard.loyalty.prizes') }}">{{ __('loyalty.owner.nav.prizes') }}</a></div>
    @endif
    @if ($games === [])
        <p class="hint mt-4">{{ __('loyalty.owner.no_games') }}</p>
    @endif

    <div class="grid lg:grid-cols-2 gap-x-12 gap-y-10 mt-12">
        @if ($qr)
            <section aria-labelledby="link-title">
                <h2 id="link-title" class="section-label border-b border-ink pb-2">{{ __('loyalty.owner.link_title') }}</h2>
                <div class="grid sm:grid-cols-[7rem_1fr] gap-5 py-5">
                    <img src="{{ route('dashboard.loyalty.qr', 'svg') }}" alt="" width="112" height="112" class="border border-rule">
                    <div class="min-w-0 text-[14px]">
                        <p>{{ __('loyalty.owner.link_text') }}</p>
                        <p class="text-[13px] text-mute break-all mt-2" dir="ltr">{{ $qr->url() }}</p>
                        <p class="mt-3 flex flex-wrap gap-4 text-[13px]">
                            <a href="{{ route('dashboard.loyalty.qr', 'png') }}">{{ __('nfc.download_png') }}</a>
                            <a href="{{ route('dashboard.loyalty.qr', 'svg') }}">{{ __('nfc.download_svg') }}</a>
                        </p>
                        <p class="hint mt-3">{{ trans_choice('loyalty.owner.cards_count', $cards, ['n' => $cards]) }}</p>
                    </div>
                </div>
            </section>
        @endif

        <section aria-labelledby="how-title">
            <h2 id="how-title" class="section-label border-b border-ink pb-2">{{ __('loyalty.owner.how_title') }}</h2>
            <ol class="text-[14px] space-y-2 mt-4 list-decimal ps-5">
                @foreach (__('loyalty.owner.how') as $line)<li>{{ $line }}</li>@endforeach
            </ol>
            <p class="text-[13px] mt-4">{{ __('loyalty.owner.strictness_now', ['level' => __('loyalty.owner.strictness.'.$settings->strictness)]) }}</p>
        </section>
    </div>

    <section class="mt-12 border-s-2 border-signal ps-4 max-w-prose" aria-labelledby="limits-title">
        <h2 id="limits-title" class="section-label mb-2">{{ __('loyalty.owner.limits_title') }}</h2>
        <ul class="text-[14px] space-y-1.5 list-disc ps-4">
            @foreach (__('loyalty.owner.limits') as $line)<li>{{ $line }}</li>@endforeach
        </ul>
    </section>
</x-layouts.owner>
