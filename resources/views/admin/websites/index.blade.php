{{-- Super Admin · Websites: every business website with its draft/live state, search, and "+ Add New Website". --}}
<x-layouts.admin :title="__('website.index.title')" :purpose="__('website.index.purpose')">
    <x-slot:actions><a href="{{ route('admin.websites.create') }}" class="btn">{{ __('website.index.add') }}</a></x-slot:actions>

    <form method="GET" class="panel-mist grid gap-3 sm:grid-cols-[2fr_1fr_auto] items-end mb-6" role="search">
        <div>
            <label for="w-q" class="block text-[12.5px] font-medium mb-1">{{ __('admin.search') }}</label>
            <input id="w-q" name="q" type="search" value="{{ $q }}" placeholder="{{ __('website.index.search') }}" class="input">
        </div>
        <div>
            <label for="w-status" class="block text-[12.5px] font-medium mb-1">{{ __('website.index.status') }}</label>
            <select id="w-status" name="status" class="input">
                <option value="">{{ __('website.index.all') }}</option>
                <option value="live" @selected($status === 'live')>{{ __('website.index.live') }}</option>
                <option value="draft" @selected($status === 'draft')>{{ __('website.index.draft') }}</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn">{{ __('admin.filter') }}</button>
            @if ($q !== '' || $status)<a href="{{ route('admin.websites.index') }}" class="btn btn-quiet">{{ __('admin.clear') }}</a>@endif
        </div>
    </form>

    @if ($rows->isEmpty())
        <x-admin.empty :title="__('website.index.none')" :text="__('admin.no_results_text')" />
    @else
        {{-- One square card per website, same shape as Businesses. The address opens the live page. --}}
        <ul class="biz-cards" role="list" data-cards>
            @foreach ($rows as $row)
                @php $b = $row['business']; @endphp
                <li class="biz-card biz-card--site">
                    <span class="biz-card__status"><span @class(['status', 'status-on' => $row['live'], 'status-off' => ! $row['live']])>{{ $row['live'] ? __('website.index.live') : __('website.index.draft') }}</span></span>
                    @if ($row['logo'])
                        <img src="{{ route('media.show', $row['logo']) }}" alt="" width="80" height="80" class="biz-card__logo" loading="lazy">
                    @else
                        <span class="biz-card__logo biz-card__logo--empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($b->label, 0, 1)) }}</span>
                    @endif
                    <h2 class="biz-card__name" title="{{ $b->label }}" dir="auto">{{ $b->label }}</h2>
                    <p class="biz-card__line" dir="ltr">@if ($row['live'])<a href="{{ route('page.show', $b->slug) }}" target="_blank" rel="noopener" aria-label="{{ __('website.index.open') }} — {{ $b->label }}">/{{ $b->slug }}</a>@else/{{ $b->slug }}@endif</p>
                    <p class="biz-card__line biz-card__role">{{ $row['plan']?->label ?? __('website.index.no_plan') }} · {{ __('website.index.design_'.$row['design']) }}</p>
                    <p class="biz-card__line biz-card__seen">@if ($row['updated']){{ __('website.index.updated') }}: <bdi dir="ltr">{{ fmt_date($row['updated']) }}</bdi>@endif</p>
                    <div class="biz-card__actions">
                        <a href="{{ route('admin.websites.preview', $b) }}" target="_blank" rel="noopener" class="btn btn-quiet btn-sm">{{ __('website.index.preview') }}<span class="sr-only"> — {{ $b->label }}</span></a>
                        <a href="{{ route('admin.websites.edit', $b) }}" class="btn btn-sm">{{ __('website.index.edit') }}<span class="sr-only"> — {{ $b->label }}</span></a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
