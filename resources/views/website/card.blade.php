{{-- Super Admin: the loyalty card of one business. The preview changes while typing; customers see it after "Save". --}}
@php
    $mode = session('show_custom') ? 'custom' : old('mode', $design['mode']);
    $custom = $design['custom'];
    $report = $custom['report'] ?? [];
    $problems = array_merge($report['missing'] ?? [], $report['root_relative'] ?? [], array_column($report['skipped'] ?? [], 'file'));
@endphp
<x-layouts.admin :title="__('card.title', ['name' => $business->label])" :purpose="__('card.purpose')">
    @unless ($on)<p class="flash mb-6" role="note">{{ __('card.locked') }}</p>@endunless

    <div class="card-design" data-card-design
         data-site-logo="{{ $siteLogo ? route('media.show', $siteLogo) : '' }}" data-own-logo="{{ $design['logo'] ? route('media.show', $design['logo']) : '' }}"
         data-texts="{{ json_encode(['gift' => __('loyalty.card.gift'), 'ready' => __('loyalty.card.ready'), 'read' => __('card.read')]) }}">

        <div class="card-design__view">
            <div data-view="ready" @if ($mode === 'custom') hidden @endif>
                <x-loyalty-card :design="$design" :business="$business" :n="4" :logo="\App\Support\CardDesign::logo($design, $siteLogo)" />
            </div>
            @if ($custom)
                <div data-view="custom" @if ($mode !== 'custom') hidden @endif>
                    <iframe class="lc-frame" title="{{ __('card.mode_custom') }}" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" referrerpolicy="no-referrer" data-src="{{ \App\Services\Loyalty\CardDesignService::url($business, $custom) }}" data-card="{{ json_encode($sample) }}"></iframe>
                    <p class="hint mt-3" data-read role="status"></p>
                    @if ($problems)<p class="error mt-2">{{ __('card.missing', ['files' => implode('، ', array_slice($problems, 0, 8))]) }}</p>@endif
                </div>
            @endif
            <div class="flex flex-wrap gap-2 mt-4">
                <button type="button" class="btn btn-quiet btn-sm" data-step="add">{{ __('card.add_visit') }}</button>
                <button type="button" class="btn btn-quiet btn-sm" data-step="reset">{{ __('card.empty_card') }}</button>
            </div>
            <p class="hint mt-3">{{ __('card.preview_note') }}</p>
        </div>

        <div class="card-design__side">
            <form method="POST" action="{{ route('admin.websites.card.update', $business) }}" enctype="multipart/form-data" data-card-form>
                @csrf
                <fieldset class="card-set">
                    <legend>{{ __('card.which') }}</legend>
                    <div class="card-pick">
                        <label><input type="radio" name="mode" value="ready" @checked($mode === 'ready')><span>{{ __('card.mode_ready') }}</span></label>
                        <label><input type="radio" name="mode" value="custom" @checked($mode === 'custom') @disabled(! $custom)><span>{{ __('card.mode_custom') }}</span></label>
                    </div>
                    @error('mode')<p class="error">{{ $message }}</p>@enderror
                </fieldset>

                <fieldset class="card-set">
                    <legend>{{ __('card.logo') }}</legend>
                    <div class="card-pick">
                        @foreach (\App\Support\CardDesign::LOGOS as $l)<label><input type="radio" name="logo_mode" value="{{ $l }}" @checked(old('logo_mode', $design['logo_mode']) === $l)><span>{{ __('card.logo_'.$l) }}</span></label>@endforeach
                    </div>
                    <label class="card-file" for="card-logo">{{ __('card.logo_file') }}</label>
                    <input id="card-logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="text-[13px] max-w-full">
                    @if (! $siteLogo)<p class="hint">{{ __('card.no_site_logo') }}</p>@endif
                    @error('logo')<p class="error">{{ $message }}</p>@enderror
                </fieldset>

                <fieldset class="card-set">
                    <legend>{{ __('card.colors') }}</legend>
                    <div class="card-presets">
                        @foreach (\App\Support\CardDesign::PRESETS as $key => $c)
                            <button type="button" data-preset="{{ json_encode($c) }}" style="background: {{ $c['background'] }}; color: {{ $c['accent'] }}; border-color: {{ $c['accent'] }}"><i style="background: {{ $c['stamp'] }}"></i>{{ __('card.preset.'.$key) }}</button>
                        @endforeach
                    </div>
                    <div class="card-colors">
                        @foreach ($design['colors'] as $k => $v)
                            <label>{{ __('card.color.'.$k) }}<input type="color" name="colors[{{ $k }}]" value="{{ old('colors.'.$k, $v) }}"></label>
                        @endforeach
                    </div>
                    @foreach (['text', 'accent', 'mark'] as $k)@error('colors.'.$k)<p class="error">{{ $message }}</p>@enderror @endforeach
                </fieldset>

                <fieldset class="card-set">
                    <legend>{{ __('card.stamp') }}</legend>
                    <div class="card-icons">
                        @foreach (\App\Support\CardDesign::ICONS as $key => $x)
                            <label title="{{ __('card.icon.'.$key) }}"><input type="radio" name="icon" value="{{ $key }}" aria-label="{{ __('card.icon.'.$key) }}" @checked(old('icon', $design['icon']) === $key)><span>{!! \App\Support\CardDesign::svg($key) !!}</span></label>
                        @endforeach
                    </div>
                    <div class="card-pick mt-3">
                        @foreach (\App\Support\CardDesign::SHAPES as $sh)<label><input type="radio" name="shape" value="{{ $sh }}" @checked(old('shape', $design['shape']) === $sh)><span>{{ __('card.shape.'.$sh) }}</span></label>@endforeach
                    </div>
                    <label class="flex items-center gap-2 text-[14px] mt-3"><input type="hidden" name="frame" value="0"><input type="checkbox" name="frame" value="1" @checked(old('frame', $design['frame']))> {{ __('card.frame') }}</label>
                </fieldset>

                <fieldset class="card-set">
                    <legend>{{ __('card.texts') }}</legend>
                    <x-admin.field name="title" :label="__('card.name')" :value="$design['title']" :placeholder="$business->label" maxlength="40" />
                    <x-admin.field name="subtitle" :label="__('card.subtitle')" :value="$design['subtitle']" maxlength="40" />
                </fieldset>
                <button type="submit" class="btn">{{ __('card.save') }}</button>
            </form>

            <section class="card-set card-upload" aria-labelledby="own-h">
                <h2 id="own-h" class="card-h">{{ __('card.own') }}</h2>
                <p class="hint">{{ __('card.own_text') }}</p>
                <form method="POST" action="{{ route('admin.websites.card.upload', $business) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="card-drop" data-drop>
                        <input type="file" name="file" accept=".html,.htm,.zip" required aria-label="{{ __('card.drop') }}">
                        <p class="font-medium">{{ __('card.drop') }}</p>
                        <p class="hint" data-drop-name>{{ $custom ? __('card.current_file', ['file' => $report['file'] ?? '']) : __('card.drop_types') }}</p>
                    </div>
                    @error('file')<p class="error">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap gap-3 mt-4">
                        <button type="submit" class="btn">{{ __('card.upload') }}</button>
                        <a href="{{ route('admin.websites.card.download', $business) }}" class="btn btn-quiet" download>{{ __('card.download') }}</a>
                    </div>
                </form>
                <details class="mt-5"><summary>{{ __('card.how') }}</summary>
                    <ul class="card-how">@foreach (__('card.how_list') as $line)<li>{{ $line }}</li>@endforeach</ul>
                </details>
            </section>
            <p class="mt-6"><a href="{{ route('admin.websites.edit', $business) }}">{{ __('website.ntag424.back') }}</a></p>
        </div>
    </div>
    @vite('resources/js/card-design.js')
</x-layouts.admin>
