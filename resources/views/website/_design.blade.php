{{--
    Step 2a — Design: Generate Website (theme + real business details) · Upload HTML · Upload ZIP.
    A new design replaces only the draft's design: business information, links, feature switches and the
    live site stay as they are until Publish.
--}}
@php
    $s = $draft->settings ?? [];
    $report = $draft->import_report ?? [];
    $currentTheme = $s['theme'] ?? 'astrea-base';
    $colors = ($s['colors'] ?? []) + \App\Services\PageService::DEFAULT_COLORS;
    $choice = old('kind') ?: ($mode === 'generated' ? 'generate' : $mode);
@endphp
<div class="editor-design mt-6">
    <div class="editor-current" role="status">
        <p class="site-links__label">{{ __('website.design.current') }}</p>
        <p class="mt-1 font-medium">
            @if ($mode === 'generated')
                {{ __('website.design.current_generated', ['theme' => $themes->firstWhere('key', $currentTheme)?->label ?? \App\Models\Theme::where('key', $currentTheme)->first()?->label ?? $currentTheme]) }}
            @else
                {{ __('website.design.current_'.$mode, ['file' => $report['file'] ?? '—', 'n' => $report['files'] ?? 1]) }}
            @endif
        </p>
    </div>

    <fieldset class="mt-6">
        <legend class="section-label">{{ __('website.design.choose') }}</legend>
        <div class="design-choices mt-3" role="radiogroup">
            @foreach (['generate', 'html', 'zip'] as $opt)
                <label class="design-choice">
                    <input type="radio" name="design_choice" value="{{ $opt }}" data-design-choice @checked($choice === $opt)>
                    <span class="design-choice__title">{{ __('website.design.'.$opt) }}</span>
                    <span class="design-choice__text">{{ __('website.design.'.$opt.'_text') }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    {{-- Generate --}}
    <div class="design-pane" data-design-pane="generate" @if($choice !== 'generate') hidden @endif>
        <form method="POST" action="{{ $r('generate') }}" data-editor-form="generate" class="mt-5">
            @csrf
            <fieldset>
                <legend class="text-[13px] font-medium">{{ __('website.design.pick_theme') }}</legend>
                <div class="theme-grid mt-3">
                    @foreach ($themes as $t)
                        @php $tc = $t->tokens['colors'] ?? []; @endphp
                        <label class="theme-tile">
                            <input type="radio" name="theme" value="{{ $t->key }}" @checked($currentTheme === $t->key) class="sr-only">
                            <span class="theme-tile__swatch" style="background: {{ $tc['background'] ?? '#fff' }}; color: {{ $tc['text'] ?? '#000' }}">
                                <span class="theme-tile__aa" @if(($t->tokens['font'] ?? 'sans') === 'serif') style="font-family: Georgia, serif" @endif>Aa</span>
                                <span class="theme-tile__accent" style="background: {{ $tc['accent'] ?? '#000' }}"></span>
                            </span>
                            <span class="theme-tile__name">{{ $t->label }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($themes->count() === 1)<p class="hint">{{ __('website.design.more_themes') }}</p>@endif
            </fieldset>
            <p class="hint mt-3">{{ __('website.design.replace_note') }}</p>
            <button type="submit" class="btn mt-3">{{ $mode === 'generated' ? __('website.design.apply_theme') : __('website.design.generate_btn') }}</button>
        </form>

        @if ($mode === 'generated')
            <form method="POST" action="{{ $r('look') }}" data-editor-form="look" class="mt-10" novalidate>
                @csrf @method('PUT')
                <h3 class="section-label">{{ __('website.design.text_colours') }}</h3>
                <div class="grid sm:grid-cols-2 gap-x-6 mt-3">
                    <x-admin.field name="headline_en" :label="__('page.headline_en')" :value="$s['headline_en'] ?? ''" required maxlength="80" />
                    <x-admin.field name="headline_ar" :label="__('page.headline_ar')" :value="$s['headline_ar'] ?? ''" dir="rtl" maxlength="80" />
                    <x-admin.field name="intro_en" :label="__('page.intro_en')" :value="$s['intro_en'] ?? ''" type="textarea" maxlength="280" />
                    <x-admin.field name="intro_ar" :label="__('page.intro_ar')" :value="$s['intro_ar'] ?? ''" type="textarea" dir="rtl" maxlength="280" />
                </div>
                <div class="grid grid-cols-3 gap-x-6 max-w-md">
                    <x-admin.field name="colors[background]" :label="__('page.color_background')" :value="$colors['background']" type="color" />
                    <x-admin.field name="colors[text]" :label="__('page.color_text')" :value="$colors['text']" type="color" />
                    <x-admin.field name="colors[accent]" :label="__('page.color_accent')" :value="$colors['accent']" type="color" />
                </div>
                <label class="flex items-center gap-2 text-[14px] mt-2">
                    <input type="hidden" name="show_contact" value="0">
                    <input type="checkbox" name="show_contact" value="1" @checked($s['show_contact'] ?? true)> {{ __('page.show_contact') }}
                </label>
                <p class="hint">{{ __('website.design.contrast_note') }}</p>
            </form>
        @endif
    </div>

    {{-- Upload HTML / ZIP (Super Admin) --}}
    @foreach (['html' => '.html,.htm,text/html', 'zip' => '.zip,application/zip'] as $kind => $accept)
        <div class="design-pane" data-design-pane="{{ $kind }}" @if($choice !== $kind) hidden @endif>
            @if ($canUpload)
                <form method="POST" action="{{ $r('upload') }}" enctype="multipart/form-data" data-editor-form="upload" class="mt-5">
                    @csrf
                    <input type="hidden" name="kind" value="{{ $kind }}">
                    <div class="field">
                        <label for="up-{{ $kind }}">{{ __('website.design.'.$kind.'_file') }}</label>
                        <input id="up-{{ $kind }}" type="file" name="file" accept="{{ $accept }}" required class="text-[13px] max-w-full">
                        <p class="hint">{{ __('website.design.'.$kind.'_hint') }}</p>
                        @error('file')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <p class="hint">{{ __('website.design.replace_note') }} {{ __('website.design.autofill_note') }} {{ __('website.design.sandbox_note') }}</p>
                    <button type="submit" class="btn mt-2">{{ __('website.design.upload_btn') }}</button>
                </form>
            @else
                <p class="editor-note mt-5">{{ __('website.design.upload_by_astrea') }}</p>
            @endif
        </div>
    @endforeach

    <p class="text-[13px] mt-8"><a href="{{ $admin ? route('admin.businesses.page', $business) : route('dashboard.page.edit') }}">{{ __('website.design.more_settings') }}</a></p>

    @if ($mode !== 'generated' && $report)
        @include('website._report', ['report' => $report])
    @endif
</div>
