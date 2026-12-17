<x-layouts.owner :title="__('engagement.owner.nav.draw')" :purpose="__('engagement.owner.draw_purpose')">
    @include('dashboard.engagement._nav')

    <section class="max-w-3xl" aria-labelledby="dr-now">
        <div class="flex flex-wrap items-baseline justify-between gap-3 border-b border-ink pb-3">
            <h2 id="dr-now" class="text-[22px] font-semibold">{{ $current->monthLabel() }}</h2>
            <span class="section-label">{{ __('engagement.owner.status.'.$current->status) }}</span>
        </div>
        <p class="mt-4 text-[15px]"><span class="text-[28px] font-semibold tabular-nums">{{ number_format($currentCount) }}</span> {{ trans_choice('engagement.owner.entries_count', $currentCount) }}</p>
        <div class="flex flex-wrap gap-3 mt-4">
            <a href="{{ route('dashboard.engagement.draw.month', $current) }}" class="btn">{{ $current->status === 'open' ? __('engagement.owner.open_month') : __('engagement.owner.see_result') }}</a>
            <a href="{{ route('engagement.draw', $business->slug) }}" target="_blank" rel="noopener" class="btn btn-quiet">{{ __('engagement.owner.open_public_draw') }}</a>
        </div>

        <form method="POST" action="{{ route('dashboard.engagement.draw.update', $current) }}" class="mt-8" novalidate>
            @csrf @method('PUT')
            <input type="hidden" name="card" value="1">
            <div class="grid sm:grid-cols-2 gap-x-6">
                <x-admin.field name="prize_en" :label="__('engagement.owner.prize_en')" :value="$current->prize_en" maxlength="120" :hint="__('engagement.owner.prize_hint')" />
                <x-admin.field name="prize_ar" :label="__('engagement.owner.prize_ar')" :value="$current->prize_ar" maxlength="120" dir="rtl" />
            </div>
            <label class="flex gap-2 items-center mt-4 text-[14px]"><input type="hidden" name="show_draw_card" value="0"><input type="checkbox" name="show_draw_card" value="1" @checked(old('show_draw_card', $showCard))> {{ __('engagement.owner.show_draw_card') }}</label>
            <div class="mt-6"><button type="submit" class="btn">{{ __('engagement.owner.save') }}</button></div>
        </form>
        <p class="hint mt-6">{{ __('engagement.owner.draw_independent') }} {{ __('owner.retention_draw', ['n' => config('astrea.retention_months')]) }}</p>
    </section>

    <section class="mt-12" aria-labelledby="dr-hist">
        <h2 id="dr-hist" class="section-label mb-3">{{ __('engagement.owner.history') }}</h2>
        @if ($history->isEmpty())
            <p class="hint">{{ __('engagement.owner.no_history') }}</p>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('engagement.owner.month') }}</th><th class="num">{{ __('engagement.owner.entries') }}</th><th>{{ __('engagement.owner.winner') }}</th><th>{{ __('engagement.owner.phone') }}</th><th>{{ __('engagement.owner.state') }}</th></tr></thead>
                <tbody>
                @foreach ($history as $d)
                    <tr>
                        <td><a href="{{ route('dashboard.engagement.draw.month', $d) }}" class="font-medium">{{ $d->monthLabel() }}</a></td>
                        <td class="num">{{ $d->entries_count }}</td>
                        <td>{{ $d->winner?->name ?? '—' }}</td>
                        <td>@if ($d->winner)<a href="tel:{{ $d->winner->phone }}" dir="ltr">{{ $d->winner->phone }}</a>@else — @endif</td>
                        <td class="text-[13px]">{{ __('engagement.owner.status.'.$d->status) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
</x-layouts.owner>
