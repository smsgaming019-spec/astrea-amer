<x-layouts.owner :title="__('engagement.owner.nav.reviews')" :purpose="__('engagement.owner.reviews_purpose')">
    @include('dashboard.engagement._nav')
    <form method="POST" action="{{ route('dashboard.engagement.reviews.update') }}" class="max-w-2xl" novalidate>
        @csrf @method('PUT')
        <x-admin.field name="google_review_url" type="url" :label="__('engagement.owner.review_url')" :value="$settings->google_review_url" :hint="__('engagement.owner.review_url_hint')" placeholder="https://g.page/r/…/review" maxlength="500" />
        <label class="flex gap-2 items-center mt-5 text-[14px]"><input type="hidden" name="show_review_card" value="0"><input type="checkbox" name="show_review_card" value="1" @checked(old('show_review_card', $settings->show_review_card))> {{ __('engagement.owner.show_review_card') }}</label>
        <div class="mt-8"><button type="submit" class="btn">{{ __('engagement.owner.save') }}</button></div>
    </form>

    <section class="mt-12 pt-6 border-t border-rule max-w-2xl" aria-labelledby="rv-rules">
        <h2 id="rv-rules" class="section-label">{{ __('engagement.owner.rules_title') }}</h2>
        <ul class="mt-3 text-[14px] list-disc ps-5 space-y-1">
            @foreach (__('engagement.owner.rules') as $rule)<li>{{ $rule }}</li>@endforeach
        </ul>
    </section>

    @if ($settings->google_review_url)
        <section class="mt-10 pt-6 border-t border-rule max-w-2xl" aria-labelledby="rv-num">
            <h2 id="rv-num" class="section-label">{{ __('engagement.owner.review_clicks_title') }}</h2>
            <p class="mt-3 text-[28px] font-semibold tabular-nums">{{ number_format($clicks30) }}</p>
            <p class="hint">{{ __('engagement.owner.review_clicks_hint') }}</p>
        </section>
    @endif
</x-layouts.owner>
