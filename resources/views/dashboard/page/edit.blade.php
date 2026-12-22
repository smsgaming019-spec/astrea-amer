@php
    $s = $draft->settings;
    $colors = $s['colors'] ?? \App\Services\PageService::DEFAULT_COLORS;
    $links = old('links', $draft->links->map->only(['type', 'url', 'label_en', 'label_ar', 'note_en', 'note_ar', 'is_visible'])->all());
    $blank = max(3, 6 - count($links));
    $media = fn ($uuid) => $uuid ? route('media.show', $uuid) : null;
@endphp
<x-layouts.owner :title="__('page.editor_title')" :purpose="__('page.editor_purpose')">
    <div class="grid xl:grid-cols-[1fr_24rem] gap-12 items-start">
        <div class="space-y-14 min-w-0">

            @if ($draft->mode === 'custom_html')
                <div class="border-s-2 border-signal ps-4 py-2 text-[14px]">{{ __('page.custom_html_note') }}</div>
            @endif

            {{-- Themes (Bundle Two). Only with the Themes feature; the chosen theme goes into the draft. --}}
            @if (app(\App\Services\EntitlementService::class)->isEnabled($business, 'themes') && $draft->mode !== 'custom_html')
                @php $current = $s['theme'] ?? 'astrea-base'; @endphp
                <section id="theme" aria-labelledby="theme-title" class="scroll-mt-6">
                    <h2 id="theme-title" class="section-label border-b border-ink pb-2">{{ __('marketing.theme_title') }}</h2>
                    <p class="text-[14px] text-mute mt-3">{{ __('marketing.theme_text') }}</p>
                    @error('theme')<p class="error mt-2">{{ $message }}</p>@enderror
                    <ul class="grid grid-cols-2 sm:grid-cols-3 gap-4 mt-5">
                        @foreach (\App\Models\Theme::where('is_active', true)->orderBy('id')->get() as $t)
                            @php $tc = $t->tokens['colors'] ?? []; @endphp
                            <li>
                                <form method="POST" action="{{ route('dashboard.page.theme') }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="theme" value="{{ $t->key }}">
                                    <button type="submit" @class(['block w-full text-start border p-0 bg-transparent cursor-pointer', 'border-ink border-2' => $current === $t->key, 'border-rule hover:border-ink' => $current !== $t->key]) @if($current === $t->key) aria-current="true" @endif>
                                        <span class="block h-20 px-3 pt-3" style="background: {{ $tc['background'] ?? '#fff' }}; color: {{ $tc['text'] ?? '#000' }}; font-family: {{ ($t->tokens['font'] ?? 'sans') === 'serif' ? 'Georgia, \'Times New Roman\', serif' : 'inherit' }}">
                                            <span class="block text-[15px] font-semibold">Aa</span>
                                            <span class="block mt-2 h-[3px] w-8" style="background: {{ $tc['accent'] ?? '#000' }}"></span>
                                        </span>
                                        <span class="block px-3 py-2 text-[13px]">{{ $t->label }}@if ($current === $t->key) <span class="text-mute">· {{ __('marketing.theme_current') }}</span>@endif</span>
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    <p class="hint">{{ __('marketing.theme_hint') }}</p>
                </section>
            @endif
            {{-- 1. Look --}}
            <section id="look" aria-labelledby="look-title" class="scroll-mt-6">
                <h2 id="look-title" class="section-label border-b border-ink pb-2">{{ __('page.section_look') }}</h2>

                <div class="grid sm:grid-cols-2 gap-8 mt-6">
                    @foreach (['logo' => $s['logo'] ?? null, 'background' => $s['background_image'] ?? null] as $purpose => $uuid)
                        <div>
                            <p class="text-[12px] font-medium mb-2">{{ __('page.image_'.$purpose) }}</p>
                            <div @class(['border border-rule flex items-center justify-center overflow-hidden bg-wash', 'h-28 w-28' => $purpose === 'logo', 'h-28 w-full' => $purpose !== 'logo'])>
                                @if ($uuid)
                                    <img src="{{ $media($uuid) }}" alt="" class="max-h-full max-w-full object-contain">
                                @else
                                    <span class="text-[12px] text-mute">{{ __('page.no_image') }}</span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('dashboard.page.upload') }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap gap-2 items-center">
                                @csrf
                                <input type="hidden" name="purpose" value="{{ $purpose }}">
                                <label class="sr-only" for="file-{{ $purpose }}">{{ __('page.choose_file') }}</label>
                                <input id="file-{{ $purpose }}" type="file" name="file" accept="image/jpeg,image/png,image/webp" required class="text-[12px] max-w-full">
                                <button type="submit" class="btn btn-quiet">{{ __('page.upload') }}</button>
                            </form>
                            @if ($uuid)
                                <form method="POST" action="{{ route('dashboard.page.image.remove') }}" class="mt-2" data-confirm="{{ __('page.confirm_remove_image') }}">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="purpose" value="{{ $purpose }}">
                                    <button type="submit" class="linkbtn">{{ __('page.remove') }}</button>
                                </form>
                            @endif
                            <p class="hint">{{ __('page.image_hint_'.$purpose) }}</p>
                        </div>
                    @endforeach
                </div>
                @error('file')<p class="error mt-2">{{ $message }}</p>@enderror

                <form method="POST" action="{{ route('dashboard.page.look') }}" class="mt-8" novalidate>
                    @csrf @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-x-6">
                        <x-admin.field name="headline_en" :label="__('page.headline_en')" :value="$s['headline_en'] ?? ''" required maxlength="80" />
                        <x-admin.field name="headline_ar" :label="__('page.headline_ar')" :value="$s['headline_ar'] ?? ''" dir="rtl" maxlength="80" />
                        <x-admin.field name="intro_en" :label="__('page.intro_en')" :value="$s['intro_en'] ?? ''" type="textarea" maxlength="280" :hint="__('page.intro_hint')" />
                        <x-admin.field name="intro_ar" :label="__('page.intro_ar')" :value="$s['intro_ar'] ?? ''" type="textarea" dir="rtl" maxlength="280" />
                    </div>
                    <div class="grid grid-cols-3 gap-x-6 max-w-md">
                        <x-admin.field name="colors[background]" :label="__('page.color_background')" :value="$colors['background']" type="color" />
                        <x-admin.field name="colors[text]" :label="__('page.color_text')" :value="$colors['text']" type="color" />
                        <x-admin.field name="colors[accent]" :label="__('page.color_accent')" :value="$colors['accent']" type="color" />
                    </div>
                    <p class="hint">{{ __('page.colors_hint') }}</p>
                    <input type="hidden" name="show_contact" value="0">
                    <label class="flex gap-2 items-center mt-5 text-[14px]"><input type="checkbox" name="show_contact" value="1" @checked(old('show_contact', $s['show_contact'] ?? true))> {{ __('page.show_contact') }}</label>
                    <button type="submit" class="btn mt-6">{{ __('page.save_draft') }}</button>
                </form>
            </section>

            {{-- 2. Links --}}
            <section id="links" aria-labelledby="links-title" class="scroll-mt-6">
                <h2 id="links-title" class="section-label border-b border-ink pb-2">{{ __('page.section_links') }}</h2>
                <p class="hint mt-3">{{ __('page.links_hint') }}</p>
                <form method="POST" action="{{ route('dashboard.page.links') }}" class="mt-4" novalidate>
                    @csrf @method('PUT')
                    <div data-rows class="space-y-3">
                        @foreach (array_merge($links, array_fill(0, $blank, ['type' => 'custom', 'url' => '', 'label_en' => '', 'label_ar' => '', 'is_visible' => true])) as $i => $link)
                            <fieldset data-row class="border border-rule p-3 grid sm:grid-cols-[9rem_1fr] gap-3">
                                <legend class="sr-only">{{ __('page.link_n', ['n' => $i + 1]) }}</legend>
                                <div>
                                    <label class="text-[12px] font-medium block mb-1" for="lt{{ $i }}">{{ __('page.link_type_label') }}</label>
                                    <select id="lt{{ $i }}" name="links[{{ $i }}][type]" class="input py-1.5">
                                        @foreach (\App\Models\PageLink::TYPES as $t)
                                            <option value="{{ $t }}" @selected(($link['type'] ?? 'custom') === $t)>{{ __('page.link_type.'.$t) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[12px] font-medium block mb-1" for="lu{{ $i }}">{{ __('page.link_url') }}</label>
                                    <input id="lu{{ $i }}" type="url" name="links[{{ $i }}][url]" value="{{ $link['url'] ?? '' }}" class="input py-1.5" placeholder="https://" @error("links.$i.url") aria-invalid="true" @enderror>
                                    @error("links.$i.url")<p class="error">{{ $message }}</p>@enderror
                                </div>
                                <div class="sm:col-start-2 grid grid-cols-2 gap-3">
                                    <input type="text" name="links[{{ $i }}][label_en]" value="{{ $link['label_en'] ?? '' }}" maxlength="60" class="input py-1.5 text-[13px]" placeholder="{{ __('page.label_en') }}" aria-label="{{ __('page.label_en') }}">
                                    <input type="text" name="links[{{ $i }}][label_ar]" value="{{ $link['label_ar'] ?? '' }}" maxlength="60" dir="rtl" class="input py-1.5 text-[13px]" placeholder="{{ __('page.label_ar') }}" aria-label="{{ __('page.label_ar') }}">
                                    <input type="text" name="links[{{ $i }}][note_en]" value="{{ $link['note_en'] ?? '' }}" maxlength="80" class="input py-1.5 text-[13px]" placeholder="{{ __('page.note_en') }}" aria-label="{{ __('page.note_en') }}">
                                    <input type="text" name="links[{{ $i }}][note_ar]" value="{{ $link['note_ar'] ?? '' }}" maxlength="80" dir="rtl" class="input py-1.5 text-[13px]" placeholder="{{ __('page.note_ar') }}" aria-label="{{ __('page.note_ar') }}">
                                </div>
                                <div class="sm:col-start-2 flex items-center gap-4 text-[13px]">
                                    <input type="hidden" name="links[{{ $i }}][is_visible]" value="0">
                                    <label class="flex gap-2 items-center"><input type="checkbox" name="links[{{ $i }}][is_visible]" value="1" @checked($link['is_visible'] ?? true)> {{ __('page.visible') }}</label>
                                    <button type="button" class="linkbtn ms-auto" data-move="up">{{ __('page.move_up') }}</button>
                                    <button type="button" class="linkbtn" data-move="down">{{ __('page.move_down') }}</button>
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                    <button type="submit" class="btn mt-6">{{ __('page.save_links') }}</button>
                </form>
            </section>

            {{-- 3. Publish and versions --}}
            <section id="publish" aria-labelledby="publish-title" class="scroll-mt-6">
                <h2 id="publish-title" class="section-label border-b border-ink pb-2">{{ __('page.section_publish') }}</h2>
                <div class="mt-4 text-[14px] space-y-1">
                    @if ($published)
                        <p>{{ __('page.live_version', ['n' => $published->version_no, 'date' => fmt_date($published->published_at, true, $business->timezone)]) }}</p>
                        <p><a href="{{ route('page.show', $business->slug) }}" target="_blank" rel="noopener" class="break-all">{{ route('page.show', $business->slug) }}</a></p>
                    @else
                        <p class="text-mute">{{ __('page.never_published') }}</p>
                    @endif
                    <p @class(['font-medium', 'text-signal' => $unpublished, 'text-mute' => ! $unpublished])>{{ $unpublished ? __('page.has_changes') : __('page.no_changes') }}</p>
                </div>
                <form method="POST" action="{{ route('dashboard.page.publish') }}" class="mt-5" data-confirm="{{ __('page.confirm_publish') }}">
                    @csrf
                    <button type="submit" class="btn" @disabled(! $unpublished)>{{ __('page.publish') }}</button>
                </form>

                @if ($versions->isNotEmpty())
                    <div class="overflow-x-auto mt-8"><table class="table">
                        <thead><tr><th>{{ __('page.version') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('page.published_at') }}</th><th></th></tr></thead>
                        <tbody>
                        @foreach ($versions as $v)
                            <tr>
                                <td class="tabular-nums">{{ $v->version_no }}</td>
                                <td>{{ __('page.version_status.'.$v->status) }}</td>
                                <td>{{ fmt_date($v->published_at, true, $business->timezone) }}</td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('dashboard.page.restore', $v->id) }}" data-confirm="{{ __('page.confirm_restore', ['n' => $v->version_no]) }}">
                                        @csrf <button type="submit" class="linkbtn">{{ __('page.restore') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table></div>
                    <p class="hint">{{ __('page.restore_hint') }}</p>
                @endif
            </section>
        </div>

        {{-- Live preview of the draft --}}
        <aside class="xl:sticky xl:top-6" aria-labelledby="preview-title">
            <div class="flex items-baseline justify-between mb-2">
                <h2 id="preview-title" class="section-label">{{ __('page.preview') }}</h2>
                <a href="{{ route('dashboard.page.preview') }}" target="_blank" rel="noopener" class="text-[12px]">{{ __('page.open_preview') }}</a>
            </div>
            <div class="border border-ink mx-auto w-full max-w-[24rem] h-[40rem] bg-wash">
                <iframe src="{{ route('dashboard.page.preview') }}" title="{{ __('page.preview') }}" class="w-full h-full" loading="lazy"></iframe>
            </div>
            <p class="hint text-center">{{ __('page.preview_hint') }}</p>
        </aside>
    </div>
</x-layouts.owner>
