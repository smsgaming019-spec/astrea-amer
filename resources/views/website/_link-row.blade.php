{{-- One row of the Links Manager. $i is the row index (or "__I__" in the template). --}}
<li class="link-row" data-link-row>
    <div class="link-row__grid">
        <div class="field">
            <label for="l{{ $i }}t">{{ __('page.link_type_label') }}</label>
            <select id="l{{ $i }}t" name="links[{{ $i }}][type]" class="input">
                @foreach (\App\Models\PageLink::TYPES as $t)<option value="{{ $t }}" @selected(($link['type'] ?? '') === $t)>{{ __('page.link_type.'.$t) }}</option>@endforeach
            </select>
        </div>
        <div class="field link-row__url">
            <label for="l{{ $i }}u">{{ __('website.links.url') }}</label>
            <input id="l{{ $i }}u" name="links[{{ $i }}][url]" value="{{ $link['url'] ?? '' }}" class="input" type="url" maxlength="500" dir="ltr" placeholder="https://">
        </div>
        <div class="field">
            <label for="l{{ $i }}e">{{ __('website.links.label_en') }}</label>
            <input id="l{{ $i }}e" name="links[{{ $i }}][label_en]" value="{{ $link['label_en'] ?? '' }}" class="input" maxlength="60">
        </div>
        <div class="field">
            <label for="l{{ $i }}a">{{ __('website.links.label_ar') }}</label>
            <input id="l{{ $i }}a" name="links[{{ $i }}][label_ar]" value="{{ $link['label_ar'] ?? '' }}" class="input" maxlength="60" dir="rtl">
        </div>
        <div class="field">
            <label for="l{{ $i }}n">{{ __('website.links.note_en') }}</label>
            <input id="l{{ $i }}n" name="links[{{ $i }}][note_en]" value="{{ $link['note_en'] ?? '' }}" class="input" maxlength="80" placeholder="{{ __('page.link_note.'.($link['type'] ?? 'custom'), [], 'en') }}">
        </div>
        <div class="field">
            <label for="l{{ $i }}m">{{ __('website.links.note_ar') }}</label>
            <input id="l{{ $i }}m" name="links[{{ $i }}][note_ar]" value="{{ $link['note_ar'] ?? '' }}" class="input" maxlength="80" dir="rtl" placeholder="{{ __('page.link_note.'.($link['type'] ?? 'custom'), [], 'ar') }}">
        </div>
        <div class="field">
            <label for="l{{ $i }}i">{{ __('website.links.icon') }}</label>
            <select id="l{{ $i }}i" name="links[{{ $i }}][icon]" class="input">
                <option value="">{{ __('website.links.icon_auto') }}</option>
                @foreach (\App\Models\PageLink::ICONS as $icon)<option value="{{ $icon }}" @selected(($link['icon'] ?? '') === $icon)>{{ __('website.icon.'.$icon) }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="link-row__tools">
        <label class="flex items-center gap-2 text-[13px]">
            <input type="hidden" name="links[{{ $i }}][is_visible]" value="0">
            <input type="checkbox" name="links[{{ $i }}][is_visible]" value="1" @checked($link['is_visible'] ?? true)> {{ __('website.links.visible') }}
        </label>
        <span class="link-row__move">
            <button type="button" class="chip-btn" data-link-move="-1" aria-label="{{ __('website.links.up') }}">↑</button>
            <button type="button" class="chip-btn" data-link-move="1" aria-label="{{ __('website.links.down') }}">↓</button>
            <button type="button" class="chip-btn" data-link-remove>{{ __('website.links.remove') }}</button>
        </span>
    </div>
</li>
