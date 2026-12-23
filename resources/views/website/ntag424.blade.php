{{-- What the Super Admin needs to program a chip. Opened by a button, audited, never cached. --}}
<x-layouts.admin :title="__('website.ntag424.program_title', ['name' => $business->label])" :purpose="__('website.ntag424.program_purpose')">
    <div class="flash flash-error mb-6" role="note">{{ __('website.ntag424.secret') }}</div>
    @if ($local)<div class="flash flash-error mb-6" role="note">{{ __('website.ntag424.local') }}</div>@endif
    <dl class="ntag-data">
        @foreach ($rows as $label => $value)
            <div>
                <dt>{{ __('website.ntag424.'.$label) }}</dt>
                <dd><code dir="ltr">{{ $value }}</code><button type="button" class="btn btn-quiet btn-sm" data-copy="{{ $value }}" data-copied="{{ __('website.links_card.copied') }}">{{ __('website.ntag424.copy') }}</button></dd>
            </div>
        @endforeach
    </dl>
    <h2 class="section-label border-b border-ink pb-2 mt-10">{{ __('website.ntag424.how') }}</h2>
    <ol class="ntag-steps">@foreach (__('website.ntag424.steps') as $step)<li>{{ $step }}</li>@endforeach</ol>
    <p class="mt-8"><a href="{{ route('admin.websites.edit', $business) }}" class="btn btn-quiet">{{ __('website.ntag424.back') }}</a></p>
</x-layouts.admin>
