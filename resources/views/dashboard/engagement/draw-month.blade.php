@php [$labels, $winnerIndex] = $wheel; $n = count($labels); @endphp
<x-layouts.owner :title="__('engagement.owner.draw_of', ['month' => $draw->monthLabel()])" :purpose="__('engagement.owner.draw_month_purpose')">
    @include('dashboard.engagement._nav')
    @error('draw')<div class="flash flash-error" role="alert">{{ $message }}</div>@enderror

    <section class="flex flex-wrap items-center gap-3 mb-8 pb-6 border-b border-rule" aria-label="{{ __('engagement.owner.state') }}">
        <span class="section-label border border-ink px-2 py-1">{{ __('engagement.owner.status.'.$draw->status) }}</span>
        <span class="text-[14px]">{{ trans_choice('engagement.owner.entries_n', $entries->total(), ['n' => $entries->total()]) }}</span>
        @if ($draw->status === 'open' && $eligible > 0)
            <x-admin.action :action="route('dashboard.engagement.draw.action', [$draw, 'pick'])" :label="__('engagement.owner.spin')" :confirm="$isCurrent ? __('engagement.owner.spin_confirm_current') : __('engagement.owner.spin_confirm')" />
        @endif
    </section>

    @if ($draw->winner)
        <section class="grid md:grid-cols-[minmax(0,320px)_1fr] gap-10 items-center mb-12" aria-labelledby="dr-win" data-draw @if($spin) data-spin @endif>
            @if ($n > 1)
                <div class="wheel" aria-hidden="true">
                    <svg viewBox="-110 -110 220 220" class="wheel-disc" data-wheel data-index="{{ $winnerIndex }}" data-count="{{ $n }}">
                        @foreach ($labels as $i => $label)
                            @php
                                $a0 = deg2rad(360 / $n * $i - 90); $a1 = deg2rad(360 / $n * ($i + 1) - 90); $mid = 360 / $n * ($i + .5);
                                $large = 360 / $n > 180 ? 1 : 0;
                                $tone = ($n % 2 && $i === $n - 1) ? 'c' : ($i % 2 ? 'b' : 'a'); // odd count: last slice gets a third tone so equal colours never touch
                            @endphp
                            <path d="M0 0 L{{ round(100 * cos($a0), 2) }} {{ round(100 * sin($a0), 2) }} A100 100 0 {{ $large }} 1 {{ round(100 * cos($a1), 2) }} {{ round(100 * sin($a1), 2) }} Z" class="seg-{{ $tone }}" />
                            <text transform="rotate({{ round($mid - 90, 2) }}) translate(56 0)" class="seg-t seg-t{{ $tone }}" text-anchor="middle" dominant-baseline="middle">{{ $label }}</text>
                        @endforeach
                        <circle r="9" class="hub" />
                    </svg>
                    <span class="wheel-pin"></span>
                </div>
            @endif
            <div class="winner" data-winner>
                <h2 id="dr-win" class="section-label">{{ $draw->status === 'confirmed' ? __('engagement.owner.winner_confirmed') : __('engagement.owner.winner_picked') }}</h2>
                <p class="text-[32px] font-semibold mt-2">{{ $draw->winner->name }}</p>
                <p class="mt-1 text-[18px]"><a href="tel:{{ $draw->winner->phone }}" dir="ltr">{{ $draw->winner->phone }}</a></p>
                <p class="hint mt-2">{{ __('engagement.owner.picked_from', ['n' => $draw->entries_at_draw, 'date' => fmt_date($draw->drawn_at, true, $business->timezone)]) }}</p>
                @if ($draw->status === 'drawn')
                    <p class="text-[14px] mt-4 max-w-prose">{{ __('engagement.owner.call_then_confirm') }}</p>
                    <div class="flex flex-wrap gap-3 mt-4">
                        <x-admin.action :action="route('dashboard.engagement.draw.action', [$draw, 'confirm'])" :label="__('engagement.owner.confirm_winner')" :confirm="__('engagement.owner.confirm_winner_q', ['name' => $draw->winner->name])" primary />
                        @if ($eligible > 1)
                            <x-admin.action :action="route('dashboard.engagement.draw.action', [$draw, 'again'])" :label="__('engagement.owner.pick_again')" :confirm="__('engagement.owner.pick_again_q', ['name' => $draw->winner->name])" />
                        @endif
                    </div>
                @else
                    <p class="hint mt-2">{{ __('engagement.owner.confirmed_at', ['date' => fmt_date($draw->confirmed_at, true, $business->timezone)]) }}</p>
                @endif
                <p class="hint mt-6">{{ __('engagement.owner.fair_note') }}</p>
            </div>
        </section>
    @endif

    <section aria-labelledby="dr-entries">
        <h2 id="dr-entries" class="section-label mb-3">{{ __('engagement.owner.entries') }}</h2>
        @if ($entries->isEmpty())
            <x-admin.empty :title="__('engagement.owner.no_entries')" :text="__('engagement.owner.no_entries_text')" />
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('engagement.owner.name') }}</th><th>{{ __('engagement.owner.phone') }}</th><th>{{ __('engagement.owner.joined') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($entries as $e)
                    <tr>
                        <td @class(['font-semibold' => $e->id === $draw->winner_entry_id])>{{ $e->name }}</td>
                        <td><a href="tel:{{ $e->phone }}" dir="ltr">{{ $e->phone }}</a></td>
                        <td class="text-[13px]">{{ fmt_date($e->created_at, true, $business->timezone) }}</td>
                        <td class="text-[12px] text-mute">@if ($e->id === $draw->winner_entry_id){{ __('engagement.owner.winner') }}@elseif ($e->passed_over_at){{ __('engagement.owner.passed_over') }}@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="mt-4">{{ $entries->links() }}</div>
        @endif
    </section>
    <p class="mt-8"><a href="{{ route('dashboard.engagement.draw') }}">{{ __('engagement.owner.back_to_draw') }}</a></p>
</x-layouts.owner>
