<div class="owner__body">
    <div class="owner__tabs" role="tablist">
        <button type="button" role="tab" aria-selected="true" data-otab="survey">{{ __('engagement.owner.nav.survey') }}</button>
        <button type="button" role="tab" aria-selected="false" data-otab="draw">{{ __('engagement.owner.nav.draw') }}</button>
    </div>
    <div data-opanel="survey">
        <dl class="owner__stats">
            <div><dt>{{ __('engagement.owner.answers_total') }}</dt><dd data-o-total></dd></div>
            <div><dt>{{ __('engagement.owner.average') }}</dt><dd data-o-avg></dd></div>
        </dl>
        <ol class="bars" data-bars></ol>
        <h3 class="owner__label">{{ __('engagement.owner.latest') }}</h3>
        <ul class="owner__list" data-comments></ul>
    </div>
    <div data-opanel="draw" hidden>
        <p class="owner__state">{{ $demo['month'] }} · <span data-o-entries></span></p>
        <div class="owner__wheel" data-owheel hidden><svg viewBox="-110 -110 220 220" data-owheel-disc></svg><span class="ps-wheel__pin" aria-hidden="true"></span></div>
        <div class="owner__winner" data-winner hidden></div>
        <div class="owner__actions">
            <button type="button" class="owner__btn" data-act="spin">{{ __('engagement.owner.spin') }}</button>
            <button type="button" class="owner__btn" data-act="confirm" hidden>{{ __('engagement.owner.confirm_winner') }}</button>
            <button type="button" class="owner__btn owner__btn--ghost" data-act="again" hidden>{{ __('engagement.owner.pick_again') }}</button>
        </div>
        <ul class="owner__list" data-entries></ul>
    </div>
    <h3 class="owner__label">{{ __('demo.activity') }}</h3>
    <ol class="owner__log" data-log></ol>
</div>
