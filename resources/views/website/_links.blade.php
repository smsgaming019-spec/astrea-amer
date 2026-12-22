{{--
    Step 2b — Links Manager: Menu, Instagram, TikTok, Facebook, WhatsApp chat and group, Google Reviews,
    Maps and custom links. Reorder, rename, change the icon, hide. For an uploaded design, choose which
    link each data-astrea-link button opens.
--}}
@php
    $rows = old('links', $draft->links->map->only(['type', 'url', 'label_en', 'label_ar', 'note_en', 'note_ar', 'icon', 'is_visible'])->all());
    $blank = ['type' => 'menu', 'url' => '', 'label_en' => '', 'label_ar' => '', 'note_en' => '', 'note_ar' => '', 'icon' => '', 'is_visible' => true];
    $rows = array_merge($rows, array_fill(0, max(1, 3 - count($rows)), $blank));
    $types = collect(\App\Models\PageLink::TYPES)->mapWithKeys(fn ($t) => [$t => __('page.link_type.'.$t)]);
    $icons = collect(\App\Models\PageLink::ICONS)->mapWithKeys(fn ($i) => [$i => __('website.icon.'.$i)]);
    $designLinks = $draft->mode === 'custom_html' ? ($draft->import_report['links'] ?? []) : [];
    $bindings = $draft->settings['bindings'] ?? [];
@endphp
<form method="POST" action="{{ $r('links') }}" data-editor-form="links" class="mt-12" novalidate>
    @csrf @method('PUT')
    <h3 class="section-label">{{ __('website.links.title') }}</h3>
    <p class="hint">{{ __('website.links.lede') }}</p>
    @error('links')<p class="error">{{ $message }}</p>@enderror

    <ol class="link-rows mt-4" data-link-rows>
        @foreach ($rows as $i => $link)
            @include('website._link-row', ['i' => $i, 'link' => $link])
        @endforeach
    </ol>
    <template data-link-template>@include('website._link-row', ['i' => '__I__', 'link' => $blank])</template>
    <button type="button" class="btn btn-quiet btn-sm mt-3" data-link-add>{{ __('website.links.add') }}</button>

    @if ($designLinks)
        <div class="mt-8">
            <h4 class="text-[13px] font-medium">{{ __('website.links.bindings') }}</h4>
            <p class="hint">{{ __('website.links.bindings_hint') }}</p>
            <div class="grid sm:grid-cols-2 gap-x-6 mt-2">
                @foreach ($designLinks as $name)
                    @php $current = $bindings[$name] ?? (in_array($name, \App\Models\PageLink::TYPES, true) ? $name : ''); @endphp
                    <div class="field">
                        <label for="bind-{{ $name }}"><code dir="ltr">data-astrea-link="{{ $name }}"</code></label>
                        <select id="bind-{{ $name }}" name="bindings[{{ $name }}]" class="input">
                            <option value="">{{ __('website.links.not_bound') }}</option>
                            @foreach ($types as $value => $label)<option value="{{ $value }}" @selected($current === $value)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <button type="submit" class="btn mt-4">{{ __('website.links.save') }}</button>
</form>
