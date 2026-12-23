@php
    $tz = $business->timezone; $M = \App\Services\Marketing\MarketingService::class;
    $state = $campaign->exists ? $campaign->state() : 'draft';
    $closed = in_array($state, ['cancelled', 'completed'], true);
    $chosenOffers = array_map('intval', old('offers', $campaign->exists ? $campaign->itemIds('offer') : []));
    $chosenEvents = array_map('intval', old('events', $campaign->exists ? $campaign->itemIds('event') : []));
@endphp
<x-layouts.owner :title="$campaign->exists ? $campaign->name : __('marketing.campaign_new')" :purpose="__('marketing.campaign_form_purpose', ['tz' => $tz])">
    @include('dashboard.marketing._nav')
    @error('campaign')<div class="flash flash-error" role="alert">{{ $message }}</div>@enderror

    @if ($campaign->exists)
        <section class="flex flex-wrap items-center gap-3 mb-8 pb-6 border-b border-rule" aria-label="{{ __('marketing.status') }}">
            @include('dashboard.marketing._state', ['state' => $state])
            <a href="{{ route('dashboard.marketing.campaigns.preview', $campaign) }}" target="_blank" rel="noopener" class="btn btn-quiet">{{ __('marketing.preview') }}</a>
            @if ($state === 'draft')
                <x-admin.action :action="route('dashboard.marketing.campaigns.action', [$campaign, 'activate'])" :label="__('marketing.activate')" :confirm="__('marketing.activate_confirm')" />
            @endif
            @if (in_array($state, ['scheduled', 'live'], true))
                <x-admin.action :action="route('dashboard.marketing.campaigns.action', [$campaign, 'pause'])" :label="__('marketing.pause')" :confirm="__('marketing.pause_confirm')" />
            @endif
            @if ($state === 'paused')
                <x-admin.action :action="route('dashboard.marketing.campaigns.action', [$campaign, 'resume'])" :label="__('marketing.resume')" />
            @endif
            @if (in_array($state, ['draft', 'scheduled', 'live', 'paused'], true))
                <x-admin.action :action="route('dashboard.marketing.campaigns.action', [$campaign, 'cancel'])" :label="__('marketing.cancel')" :confirm="__('marketing.cancel_confirm')" danger />
            @endif
        </section>
    @endif

    <p class="text-[14px] max-w-prose mb-6">{{ __('marketing.campaign_explain') }}</p>

    <form method="POST" action="{{ $campaign->exists ? route('dashboard.marketing.campaigns.update', $campaign) : route('dashboard.marketing.campaigns.store') }}" class="max-w-3xl" novalidate>
        @csrf @if ($campaign->exists) @method('PUT') @endif
        <fieldset @disabled($closed)>
            <div class="grid sm:grid-cols-2 gap-x-6">
                <x-admin.field name="name" :label="__('marketing.campaign_name')" :value="$campaign->name" required maxlength="80" />
                <x-admin.field name="kind" :label="__('marketing.campaign_kind')" :value="$campaign->kind ?? 'custom'" :options="collect(\App\Models\Campaign::KINDS)->mapWithKeys(fn ($k) => [$k => __('marketing.type.'.$k)])->all()" />
                @if ($themes->isNotEmpty())
                    <x-admin.field name="theme_id" :label="__('marketing.theme_while_live')" :value="$campaign->theme_id" :options="['' => __('marketing.no_theme')] + $themes->mapWithKeys(fn ($t) => [$t->id => $t->label])->all()" :hint="__('marketing.campaign_theme_hint')" />
                @endif
                <x-admin.field name="starts_at" type="datetime-local" :label="__('marketing.starts_at')" :value="$M::toLocal($campaign->starts_at, $tz)" required />
                <x-admin.field name="ends_at" type="datetime-local" :label="__('marketing.ends_at')" :value="$M::toLocal($campaign->ends_at, $tz)" required />
            </div>
            @error('theme_id')<p class="error">{{ $message }}</p>@enderror

            <div class="grid sm:grid-cols-2 gap-8 mt-8">
                <fieldset>
                    <legend class="section-label border-b border-ink pb-2 w-full">{{ __('marketing.nav.offers') }}</legend>
                    @error('offers')<p class="error mt-2">{{ $message }}</p>@enderror
                    @forelse ($offers as $o)
                        <label class="flex gap-2 items-center py-2 text-[14px] border-b border-rule"><input type="checkbox" name="offers[]" value="{{ $o->id }}" @checked(in_array($o->id, $chosenOffers, true))> {{ $o->label }}</label>
                    @empty
                        <p class="hint">{{ __('marketing.none_available') }}</p>
                    @endforelse
                </fieldset>
                <fieldset>
                    <legend class="section-label border-b border-ink pb-2 w-full">{{ __('marketing.nav.events') }}</legend>
                    @forelse ($events as $e)
                        <label class="flex gap-2 items-center py-2 text-[14px] border-b border-rule"><input type="checkbox" name="events[]" value="{{ $e->id }}" @checked(in_array($e->id, $chosenEvents, true))> {{ $e->label }}</label>
                    @empty
                        <p class="hint">{{ __('marketing.none_available') }}</p>
                    @endforelse
                </fieldset>
            </div>
            <p class="hint mt-4">{{ __('marketing.campaign_items_hint') }}</p>
            @unless ($closed)
                <div class="flex flex-wrap gap-3 mt-8"><button type="submit" class="btn">{{ __('marketing.save') }}</button><a href="{{ route('dashboard.marketing.campaigns') }}" class="btn btn-quiet">{{ __('marketing.back') }}</a></div>
            @endunless
        </fieldset>
    </form>
    @if ($campaign->exists)
        <section class="mt-12 max-w-3xl" aria-labelledby="results-h">
            <h2 id="results-h" class="section-label border-b border-ink pb-2">{{ __('marketing.results') }}</h2>
            @if ($results)
                <p class="py-3 text-[14px]">{{ __('marketing.results_text', ['from' => fmt_date(\Carbon\Carbon::parse($results['from']), false), 'to' => fmt_date(\Carbon\Carbon::parse($results['to']), false), 'visits' => number_format($results['visits']), 'shown' => number_format($results['shown']), 'opened' => number_format($results['opened'])]) }}</p>
                @include('dashboard.marketing._offer-stats', ['rows' => $results['offers']])
                <p class="hint">{{ __('marketing.results_hint') }}</p>
            @else
                <p class="py-3 text-[14px] text-mute">{{ __('marketing.results_none') }}</p>
            @endif
        </section>
        <section class="mt-12 max-w-3xl" aria-labelledby="history-h">
            <h2 id="history-h" class="section-label border-b border-ink pb-2">{{ __('marketing.history') }}</h2>
            <ul class="text-[14px]">
                @foreach ($history as $h)
                    <li class="flex flex-wrap justify-between gap-x-4 py-2 border-b border-rule"><span>{{ __('marketing.history_action.'.\Illuminate\Support\Str::after($h->action, '.')) }}@if (isset($actors[$h->actor_user_id])) <span class="text-mute">{{ $actors[$h->actor_user_id] }}</span>@endif</span><time class="text-mute">{{ fmt_date($h->created_at, true, $tz) }}</time></li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($campaign->exists && in_array($state, ['draft', 'cancelled', 'completed'], true))
        <div class="mt-12 pt-6 border-t border-rule">
            <x-admin.action :action="route('dashboard.marketing.campaigns.destroy', $campaign)" method="DELETE" :label="__('marketing.delete_campaign')" :confirm="__('marketing.delete_campaign_confirm')" danger />
        </div>
    @endif
</x-layouts.owner>
