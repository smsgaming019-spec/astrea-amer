<div class="owner__body">
    <h3 class="owner__label">{{ __('demo.marketing.o_theme') }}</h3>
    <div class="swatches" role="radiogroup" aria-label="{{ __('demo.marketing.o_theme') }}" data-swatches>
        @foreach ($demo['themes'] as $th)
            <button type="button" role="radio" aria-checked="{{ $th['key'] === 'ivory-editorial' ? 'true' : 'false' }}" data-theme-key="{{ $th['key'] }}" style="--s-bg: {{ $th['colors']['background'] }}; --s-fg: {{ $th['colors']['text'] }}; --s-ac: {{ $th['colors']['accent'] }}">
                <span class="swatch__aa" aria-hidden="true">Aa</span><span class="swatch__name">{{ $th['name'] }}</span>
            </button>
        @endforeach
    </div>
    <h3 class="owner__label">{{ __('demo.marketing.o_live') }}</h3>
    <label class="switch"><input type="checkbox" data-toggle="event"><span>{{ __('demo.marketing.o_event', ['name' => $demo['event']['name']]) }}</span></label>
    <label class="switch"><input type="checkbox" data-toggle="campaign"><span>{{ __('demo.marketing.o_campaign', ['name' => $demo['campaign']['name']]) }}</span></label>
    <p class="owner__state" data-state aria-live="polite"></p>
    <h3 class="owner__label">{{ __('demo.activity') }}</h3>
    <ol class="owner__log" data-log></ol>
</div>
