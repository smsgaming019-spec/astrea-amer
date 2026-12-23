@php
    $tz = $business->timezone; $M = \App\Services\Marketing\MarketingService::class;
    $rows = array_values(old('items', $items->map->only(['kind', 'offer_id', 'menu_item_id', 'value', 'description_en', 'description_ar'])->all()));
    while (count($rows) < \App\Models\Event::MAX_ITEMS) { $rows[] = ['kind' => 'discount', 'offer_id' => null, 'value' => '', 'description_en' => '', 'description_ar' => '']; }
@endphp
<x-layouts.owner :title="$event->exists ? $event->label : __('marketing.event_new')" :purpose="__('marketing.event_form_purpose', ['tz' => $tz])">
    @include('dashboard.marketing._nav')
    @if ($controlled)
        <div class="border-s-2 border-signal ps-4 py-2 text-[14px] mb-6">{{ __('marketing.controlled_note', ['name' => $controlled]) }}</div>
    @endif
    <form method="POST" action="{{ $event->exists ? route('dashboard.marketing.events.update', $event) : route('dashboard.marketing.events.store') }}" class="max-w-3xl" novalidate>
        @csrf @if ($event->exists) @method('PUT') @endif
        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="name_en" :label="__('marketing.name_en')" :value="$event->name_en" maxlength="80" />
            <x-admin.field name="name_ar" :label="__('marketing.name_ar')" :value="$event->name_ar" maxlength="80" dir="rtl" />
            <x-admin.field name="type" :label="__('marketing.type_label')" :value="$event->type" :options="collect(\App\Models\Event::TYPES)->mapWithKeys(fn ($t) => [$t => __('marketing.type.'.$t)])->all()" />
            @if ($themes->isNotEmpty())
                <x-admin.field name="theme_id" :label="__('marketing.theme_while_live')" :value="$event->theme_id" :options="['' => __('marketing.no_theme')] + $themes->mapWithKeys(fn ($t) => [$t->id => $t->label])->all()" :hint="__('marketing.theme_while_live_hint')" />
            @else
                <div></div>
            @endif
            <x-admin.field name="starts_at" type="datetime-local" :label="__('marketing.starts_at')" :value="$M::toLocal($event->starts_at, $tz)" required />
            <x-admin.field name="ends_at" type="datetime-local" :label="__('marketing.ends_at')" :value="$M::toLocal($event->ends_at, $tz)" required />
        </div>

        {{-- Schedule: once, every day, chosen weekdays or chosen days of the month, between two times. --}}
        @php
            $days = array_map('intval', old('repeat_days', $event->repeatDays()));
            $monthDays = array_map('intval', old('repeat_month_days', $event->monthDays()));
            $mode = old('repeat_mode', $event->repeatMode());
        @endphp
        <fieldset class="repeat mt-6 border border-rule rounded-[var(--radius-s)] p-4">
            <legend class="px-1 text-[13px] font-medium">{{ __('marketing.repeat_title') }}</legend>
            <div class="flex flex-wrap gap-2">
                @foreach (['none', 'daily', 'weekly', 'monthly'] as $m)
                    <label class="chip-btn gap-1.5 cursor-pointer"><input type="radio" name="repeat_mode" value="{{ $m }}" @checked($mode === $m)> {{ __('marketing.repeat_mode.'.$m) }}</label>
                @endforeach
            </div>
            <div class="repeat__weekly flex flex-wrap gap-2 mt-4" role="group" aria-label="{{ __('marketing.repeat_days') }}">
                @foreach (range(1, 7) as $d)
                    <label class="chip-btn gap-1.5 cursor-pointer"><input type="checkbox" name="repeat_days[]" value="{{ $d }}" @checked(in_array($d, $days, true))> {{ __('marketing.weekday_short.'.$d) }}</label>
                @endforeach
            </div>
            @error('repeat_days')<p class="error">{{ $message }}</p>@enderror
            <div class="repeat__monthly flex flex-wrap gap-2 mt-4" role="group" aria-label="{{ __('marketing.repeat_month_days') }}">
                @foreach (range(1, 31) as $d)
                    <label class="chip-btn gap-1.5 cursor-pointer"><input type="checkbox" name="repeat_month_days[]" value="{{ $d }}" @checked(in_array($d, $monthDays, true))> {{ $d }}</label>
                @endforeach
                <p class="hint w-full">{{ __('marketing.repeat_month_hint') }}</p>
            </div>
            @error('repeat_month_days')<p class="error">{{ $message }}</p>@enderror
            <div class="repeat__times grid grid-cols-2 gap-x-6 max-w-sm">
                <x-admin.field name="daily_start" type="time" :label="__('marketing.daily_start')" :value="$event->daily_start ? substr($event->daily_start, 0, 5) : '17:00'" />
                <x-admin.field name="daily_end" type="time" :label="__('marketing.daily_end')" :value="$event->daily_end ? substr($event->daily_end, 0, 5) : '19:00'" />
                <p class="hint col-span-2">{{ __('marketing.repeat_hint', ['tz' => $tz]) }}</p>
            </div>
        </fieldset>

        <div class="grid sm:grid-cols-2 gap-x-6">
            <x-admin.field name="banner_en" :label="__('marketing.banner_en')" :value="$event->banner_en" maxlength="160" />
            <x-admin.field name="banner_ar" :label="__('marketing.banner_ar')" :value="$event->banner_ar" maxlength="160" dir="rtl" />
        </div>

        <fieldset class="mt-8">
            <legend class="section-label border-b border-ink pb-2 w-full">{{ __('marketing.event_items') }}</legend>
            <p class="hint">{{ __('marketing.event_items_hint') }}</p>
            @error('items')<p class="error">{{ $message }}</p>@enderror
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>{{ __('marketing.kind_label') }}</th><th>{{ __('marketing.value') }}</th><th>{{ __('marketing.description_en') }}</th><th>{{ __('marketing.description_ar') }}</th><th>{{ __('marketing.offer') }}</th>@if ($menuItems->isNotEmpty())<th>{{ __('menu.link_item') }}</th>@endif</tr></thead>
                <tbody>
                @foreach ($rows as $i => $r)
                    <tr>
                        <td><select name="items[{{ $i }}][kind]" class="input py-1.5" aria-label="{{ __('marketing.kind_label') }} {{ $i + 1 }}">@foreach (\App\Models\EventOffer::KINDS as $k)<option value="{{ $k }}" @selected(($r['kind'] ?? '') === $k)>{{ __('marketing.kind.'.$k) }}</option>@endforeach</select></td>
                        <td><input name="items[{{ $i }}][value]" value="{{ $r['value'] ?? '' }}" maxlength="40" class="input py-1.5 w-28" placeholder="-20%" aria-label="{{ __('marketing.value') }} {{ $i + 1 }}"></td>
                        <td><input name="items[{{ $i }}][description_en]" value="{{ $r['description_en'] ?? '' }}" maxlength="120" class="input py-1.5 min-w-40" aria-label="{{ __('marketing.description_en') }} {{ $i + 1 }}"></td>
                        <td><input name="items[{{ $i }}][description_ar]" value="{{ $r['description_ar'] ?? '' }}" maxlength="120" dir="rtl" class="input py-1.5 min-w-40" aria-label="{{ __('marketing.description_ar') }} {{ $i + 1 }}"></td>
                        <td><select name="items[{{ $i }}][offer_id]" class="input py-1.5" aria-label="{{ __('marketing.offer') }} {{ $i + 1 }}"><option value="">—</option>@foreach ($offers as $o)<option value="{{ $o->id }}" @selected((string) ($r['offer_id'] ?? '') === (string) $o->id)>{{ $o->label }}</option>@endforeach</select></td>
                        @if ($menuItems->isNotEmpty())<td><select name="items[{{ $i }}][menu_item_id]" class="input py-1.5" aria-label="{{ __('menu.link_item') }} {{ $i + 1 }}"><option value="">—</option>@foreach ($menuItems as $m)<option value="{{ $m->id }}" @selected((string) ($r['menu_item_id'] ?? '') === (string) $m->id)>{{ $m->label }}</option>@endforeach</select></td>@endif
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </fieldset>

        <input type="hidden" name="is_active" value="0">
        <label class="flex gap-2 items-center mt-6 text-[14px]"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $event->status === 'active'))> {{ __('marketing.event_active') }}</label>
        <div class="flex flex-wrap gap-3 mt-8"><button type="submit" class="btn">{{ __('marketing.save') }}</button><a href="{{ route('dashboard.marketing.events') }}" class="btn btn-quiet">{{ __('marketing.back') }}</a></div>
    </form>
    @if ($event->exists)
        <div class="mt-12 pt-6 border-t border-rule">
            <x-admin.action :action="route('dashboard.marketing.events.destroy', $event)" method="DELETE" :label="__('marketing.delete_event')" :confirm="__('marketing.delete_event_confirm')" danger />
        </div>
    @endif
</x-layouts.owner>
