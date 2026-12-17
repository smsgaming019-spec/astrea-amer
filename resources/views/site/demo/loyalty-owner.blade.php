<div class="owner__body">
    <dl class="owner__stats">
        <div><dt>{{ __('demo.loyalty.o_day') }}</dt><dd data-o-day>1</dd></div>
        <div><dt>{{ __('demo.loyalty.o_visits') }}</dt><dd data-o-visits>0</dd></div>
        <div><dt>{{ __('demo.loyalty.o_codes') }}</dt><dd data-o-codes>0</dd></div>
    </dl>
    <button type="button" class="owner__btn" data-act="next-day">{{ __('demo.loyalty.next_day') }}</button>
    <h3 class="owner__label">{{ __('demo.loyalty.o_codes_title') }}</h3>
    <ul class="owner__list" data-o-codelist><li class="owner__empty">{{ __('demo.loyalty.o_no_codes') }}</li></ul>
    <h3 class="owner__label">{{ __('demo.activity') }}</h3>
    <ol class="owner__log" data-log></ol>
</div>
