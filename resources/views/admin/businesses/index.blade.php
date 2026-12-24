@php $filtered = $q !== '' || $status || $sub || $bundleId; @endphp
<x-layouts.admin :title="__('admin.businesses')" :purpose="__('admin.businesses_purpose')">
    <x-slot:actions><a href="{{ route('admin.businesses.create') }}" class="btn">{{ __('admin.new_business') }}</a></x-slot:actions>

    {{-- Search + filters: one row on desktop, stacked on phones. Plain GET, so results can be bookmarked. --}}
    <form method="GET" class="panel-mist grid gap-3 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto] items-end mb-6" role="search">
        <div>
            <label for="f-q" class="block text-[12.5px] font-medium mb-1">{{ __('admin.search') }}</label>
            <input id="f-q" name="q" type="search" value="{{ $q }}" placeholder="{{ __('admin.business_search_placeholder') }}" class="input" autofocus>
        </div>
        <div>
            <label for="f-status" class="block text-[12.5px] font-medium mb-1">{{ __('admin.status_label') }}</label>
            <select id="f-status" name="status" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (['active', 'suspended', 'archived'] as $v)<option value="{{ $v }}" @selected($status === $v)>{{ __('admin.status.'.$v) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-sub" class="block text-[12.5px] font-medium mb-1">{{ __('admin.subscription_filter') }}</label>
            <select id="f-sub" name="sub" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach (['active', 'expiring', 'grace', 'none'] as $v)<option value="{{ $v }}" @selected($sub === $v)>{{ __('admin.sub_filter.'.$v) }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="f-bundle" class="block text-[12.5px] font-medium mb-1">{{ __('admin.bundle_filter') }}</label>
            <select id="f-bundle" name="bundle" class="input">
                <option value="">{{ __('admin.all') }}</option>
                @foreach ($bundles as $bd)<option value="{{ $bd->id }}" @selected($bundleId === $bd->id)>{{ $bd->label }}</option>@endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn">{{ __('admin.filter') }}</button>
            @if ($filtered)<a href="{{ route('admin.businesses.index') }}" class="btn btn-quiet">{{ __('admin.clear') }}</a>@endif
        </div>
    </form>

    @if ($businesses->isEmpty())
        <x-admin.empty :title="$filtered ? __('admin.no_results') : __('admin.no_businesses')" :text="$filtered ? __('admin.no_results_text') : __('admin.no_businesses_text')" />
    @else
        <p class="text-[13px] text-mute mb-3" role="status">{{ trans_choice('admin.n_results', $businesses->total(), ['n' => $businesses->total()]) }}</p>
        {{-- One square card per business (owner 2026-12-23): logo, name, plan. The owner's email and billing are in Details. --}}
        <ul class="biz-cards" role="list" data-cards>
            @foreach ($businesses as $b)
                @php $logo = $logos[$b->id] ?? null; $plan = $plans[$b->id] ?? null; @endphp
                <li class="biz-card">
                    <span class="biz-card__status"><x-admin.status :value="$b->status->value" /></span>
                    @if ($logo)
                        <img src="{{ route('media.show', $logo) }}" alt="" width="96" height="96" class="biz-card__logo" loading="lazy">
                    @else
                        <span class="biz-card__logo biz-card__logo--empty" aria-hidden="true">{{ mb_strtoupper(mb_substr($b->label, 0, 1)) }}</span>
                    @endif
                    <h2 class="biz-card__name" title="{{ $b->label }}" dir="auto">{{ $b->label }}</h2>
                    <p class="biz-card__plan">{{ $plan ? __('admin.card_plan', ['plan' => $plan->label]) : __('admin.no_plan') }}</p>
                    <div class="biz-card__actions">
                        @if (isset($live[$b->id]) && $b->status->value === 'active')
                        <a href="{{ route('page.show', $b->slug) }}" target="_blank" rel="noopener" class="btn btn-quiet btn-sm">{{ __('admin.open_page') }}<span class="sr-only"> — {{ $b->label }}</span></a>
                        @else
                        {{-- No published website yet (or suspended): the public address would only show an error. --}}
                        <a href="{{ route('admin.websites.edit', $b) }}" class="btn btn-quiet btn-sm">{{ __('website.index.edit') }}<span class="sr-only"> — {{ $b->label }}</span></a>
                        @endif
                        <a href="{{ route('admin.businesses.show', $b) }}" class="btn btn-sm">{{ __('admin.details') }}<span class="sr-only"> — {{ $b->label }}</span></a>
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $businesses->links() }}</div>
    @endif
</x-layouts.admin>
