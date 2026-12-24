{{--
    One website editor for the Super Admin (any business) and the owner (own business).
    Three steps on one page (switching steps never loses typed text), a live phone preview beside the form
    and a persistent action bar: Save draft · Preview · Publish website. Saves go to the draft through
    fetch() (no page reload); without JavaScript every form still posts normally.
--}}
@php
    $live = (bool) $published;
    $mode = $draft->mode === 'custom_html' ? ($draft->asset_root ? 'zip' : 'html') : 'generated';
    $title = $admin ? __('website.title_admin', ['name' => $business->label]) : __('website.title');
@endphp
<x-dynamic-component :component="$admin ? 'layouts.admin' : 'layouts.owner'" :title="$title" :purpose="__('website.purpose')">
    @if (session('setup_url'))
        <div class="flash mb-6" role="status">
            <p class="font-medium">{{ __('website.owner_invited') }}</p>
            <p class="text-[13px] text-mute mt-1">{{ __('admin.setup_link_explainer') }}</p>
            <input type="text" readonly value="{{ session('setup_url') }}" class="input mt-3 font-mono text-[12px]" onclick="this.select()" aria-label="{{ __('admin.setup_link') }}">
        </div>
    @endif

    <div @class(["editor", "editor--admin" => $admin]) data-editor data-preview="{{ $r('preview') }}" data-saved-label="{{ __('website.bar.saved') }}" data-saving-label="{{ __('website.bar.saving') }}" data-dirty-label="{{ __('website.bar.dirty') }}" data-error-label="{{ __('website.bar.error') }}">
        @include('website._main-link')

        <nav class="editor-steps" aria-label="{{ __('website.steps_label') }}">
            @foreach ([1 => 'info', 2 => 'design', 3 => 'features'] as $n => $key)
                <a href="#step-{{ $n }}" class="editor-step" data-step-tab="{{ $n }}" @if ($n === 1) aria-current="step" @endif>
                    <span class="editor-step__n">{{ $n }}</span>
                    <span class="editor-step__label">{{ __('website.step.'.$key) }}</span>
                </a>
            @endforeach
        </nav>

        <div class="editor-grid">
            <div class="editor-main min-w-0">
                <section id="step-1" class="editor-panel" data-step="1" aria-labelledby="step-1-h">
                    <h2 id="step-1-h" class="editor-panel__title">{{ __('website.step.info') }}</h2>
                    <p class="editor-panel__lede">{{ __('website.step_lede.info') }}</p>
                    @include('website._info', ['creating' => false])
                    @include('website._hours')
                    @include('website._site-links')
                    @include('website._business-card')
                </section>

                <section id="step-2" class="editor-panel" data-step="2" aria-labelledby="step-2-h">
                    <h2 id="step-2-h" class="editor-panel__title">{{ __('website.step.design') }}</h2>
                    <p class="editor-panel__lede">{{ __('website.step_lede.design') }}</p>
                    @include('website._design', ['mode' => $mode])
                    @include('website._links')
                </section>

                <section id="step-3" class="editor-panel" data-step="3" aria-labelledby="step-3-h">
                    <h2 id="step-3-h" class="editor-panel__title">{{ __('website.step.features') }}</h2>
                    <p class="editor-panel__lede">{{ __('website.step_lede.features') }}</p>
                    @include('website._features')
                </section>
            </div>

            <aside class="editor-preview" aria-label="{{ __('website.preview.label') }}" data-preview-pane>
                <div class="editor-preview__bar">
                    <span class="text-[12px] text-mute">{{ __('website.preview.label') }}</span>
                    <div class="editor-preview__devices" role="group" aria-label="{{ __('website.preview.device') }}">
                        <button type="button" class="chip-btn is-on" data-device="phone" aria-pressed="true">{{ __('website.preview.phone') }}</button>
                        <button type="button" class="chip-btn" data-device="desktop" aria-pressed="false">{{ __('website.preview.desktop') }}</button>
                    </div>
                    <button type="button" class="chip-btn editor-preview__close" data-preview-close>{{ __('website.preview.close') }}</button>
                </div>
                <div class="editor-phone" data-frame="phone">
                    <iframe src="{{ $r('preview') }}" title="{{ __('website.preview.label') }}" data-preview-frame loading="lazy"></iframe>
                    <div class="editor-phone__loading" data-preview-loading hidden>{{ __('website.preview.loading') }}</div>
                </div>
                <p class="text-[12px] text-mute mt-3">{{ __('website.preview.note') }}</p>
            </aside>
        </div>

        {{-- Persistent action bar --}}
        <div class="editor-bar" role="region" aria-label="{{ __('website.bar.label') }}">
            <div class="editor-bar__status">
                <span @class(['chip-plan', 'is-on' => $live])>{{ $live ? __('website.bar.live', ['n' => \App\Models\PageVersion::find($page->published_version_id)?->version_no]) : __('website.bar.not_live') }}</span>
                <span class="text-[13px] text-mute" data-save-status aria-live="polite">{{ $unpublished && $live ? __('website.bar.unpublished') : __('website.bar.draft_ok') }}</span>
            </div>
            <div class="editor-bar__actions">
                <button type="button" class="btn btn-quiet" data-save-all>{{ __('website.bar.save') }}</button>
                <a href="{{ $r('preview') }}" target="_blank" rel="noopener" class="btn btn-quiet" data-preview-open>{{ __('website.bar.preview') }}</a>
                <form method="POST" action="{{ $r('publish') }}" data-editor-form="publish" data-confirm="{{ $live ? __('website.bar.confirm_publish') : __('website.bar.confirm_first_publish') }}">
                    @csrf
                    <button type="submit" class="btn">{{ __('website.bar.publish') }}</button>
                </form>
            </div>
        </div>
    </div>
    @vite('resources/js/editor.js')
</x-dynamic-component>
