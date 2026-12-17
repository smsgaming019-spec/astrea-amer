<x-layouts.admin :title="__('admin.page_admin_title', ['name' => $business->label])" :purpose="__('admin.page_admin_purpose')">
    <x-slot:actions><a href="{{ route('admin.businesses.show', $business) }}" class="btn btn-quiet">{{ __('admin.open_business') }}</a></x-slot:actions>

    <div class="grid lg:grid-cols-[1fr_20rem] gap-10">
        <div class="space-y-10 min-w-0">
            <section>
                <h2 class="section-label border-b border-ink pb-2 mb-3">{{ __('admin.details') }}</h2>
                <x-admin.dl :items="[
                    __('admin.page_path') => route('page.show', $business->slug),
                    __('admin.page_mode') => __('admin.page_mode_'.$draft->mode),
                    __('admin.page_live') => $published ? __('page.live_version', ['n' => $published->version_no, 'date' => fmt_date($published->published_at, true)]) : __('page.never_published'),
                    __('page.section_links') => $draft->links->count(),
                ]" />
                @if ($published)<p class="mt-3 text-[13px]"><a href="{{ route('page.show', $business->slug) }}" target="_blank" rel="noopener">{{ __('admin.open_live_page') }}</a></p>@endif
            </section>

            <section>
                <h2 class="section-label border-b border-ink pb-2">{{ __('admin.custom_html') }}</h2>
                <p class="text-[13px] text-mute mt-3 max-w-prose">{{ __('admin.custom_html_explainer') }}</p>
                <form method="POST" action="{{ route('admin.businesses.page.html', $business) }}" enctype="multipart/form-data" class="mt-4" data-confirm="{{ __('admin.confirm_custom_html') }}" novalidate>
                    @csrf
                    <div class="field">
                        <label for="html">{{ __('admin.paste_html') }}</label>
                        <textarea id="html" name="html" rows="10" class="input font-mono text-[12px]" spellcheck="false">{{ old('html') }}</textarea>
                        @error('html')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="html-file">{{ __('admin.or_upload_html') }}</label>
                        <input id="html-file" type="file" name="file" accept=".html,.htm,text/html" class="text-[13px]">
                        @error('file')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn mt-5">{{ __('admin.save_custom_html') }}</button>
                </form>
                @if ($draft->mode === 'custom_html')
                    <div class="mt-5">
                        <x-admin.action :action="route('admin.businesses.page.builder', $business)" :label="__('admin.back_to_builder')" :confirm="__('admin.confirm_back_to_builder')" />
                    </div>
                @endif
                <p class="hint mt-3">{{ __('admin.custom_html_draft_note') }}</p>
            </section>

            @if ($versions->isNotEmpty())
                <section>
                    <h2 class="section-label border-b border-ink pb-2">{{ __('page.version') }}</h2>
                    <div class="overflow-x-auto"><table class="table">
                        <thead><tr><th>{{ __('page.version') }}</th><th>{{ __('admin.status_label') }}</th><th>{{ __('admin.page_mode') }}</th><th>{{ __('page.published_at') }}</th></tr></thead>
                        <tbody>
                        @foreach ($versions as $v)
                            <tr><td class="tabular-nums">{{ $v->version_no }}</td><td>{{ __('page.version_status.'.$v->status) }}</td><td>{{ __('admin.page_mode_'.$v->mode) }}</td><td>{{ fmt_date($v->published_at, true) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table></div>
                </section>
            @endif
        </div>

        <aside class="space-y-8">
            <section class="border-t border-ink pt-4">
                <h2 class="section-label mb-3">{{ __('admin.preview_draft') }}</h2>
                <p class="text-[13px] text-mute mb-3">{{ __('admin.preview_explainer') }}</p>
                <x-admin.action :action="route('admin.businesses.page.preview.start', $business)" :label="__('admin.open_preview')" reason />
            </section>
            <section class="border-t border-rule pt-4">
                <h2 class="section-label mb-3">{{ __('page.publish') }}</h2>
                <x-admin.action :action="route('admin.businesses.page.publish', $business)" :label="__('admin.publish_draft')" :confirm="__('admin.confirm_publish_for', ['name' => $business->label])" />
            </section>
            <section class="border-t border-rule pt-4 text-[13px]">
                <h2 class="section-label mb-3">{{ __('admin.recent_previews') }}</h2>
                @forelse ($previews as $p)
                    <p class="py-1">{{ fmt_date($p->started_at, true) }} — {{ $p->reason }}</p>
                @empty
                    <p class="text-mute">{{ __('admin.no_previews') }}</p>
                @endforelse
            </section>
        </aside>
    </div>
</x-layouts.admin>
