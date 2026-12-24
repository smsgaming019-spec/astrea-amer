<x-layouts.owner :title="__('loyalty.owner.nav.customers')" :purpose="__('loyalty.owner.customers_purpose')">
    @include('dashboard.loyalty._nav')
    <form method="GET" class="flex flex-wrap gap-3 items-end mb-6" role="search">
        <div class="field mb-0"><label for="q">{{ __('loyalty.owner.search') }}</label><input id="q" name="q" type="search" value="{{ $q }}" class="input w-64"></div>
        <div class="field mb-0"><label for="filter">{{ __('loyalty.owner.filter') }}</label>
            <select id="filter" name="filter" class="input">
                <option value="">{{ __('loyalty.owner.filter_all') }}</option>
                @foreach (['reward', 'locked', 'blocked'] as $f)<option value="{{ $f }}" @selected($filter === $f)>{{ __('loyalty.owner.filter_'.$f) }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-quiet">{{ __('loyalty.owner.show') }}</button>
    </form>

    @if ($total > 0 && auth()->user()->isOwner())
        <div class="flex flex-wrap items-center gap-4 mb-6">
            <a href="{{ route('dashboard.loyalty.customers.file') }}" class="btn" download>{{ __('loyalty.owner.download') }}</a>
            <p class="text-[13px] text-mute">{{ __('loyalty.owner.download_hint', ['n' => $total]) }}</p>
        </div>
    @endif

    @if ($customers->isEmpty())
        <x-admin.empty :title="__('loyalty.owner.no_customers')" :text="__('loyalty.owner.no_customers_text')" />
    @else
        <x-cards>
            @foreach ($customers as $c)
                @php [$cycle, $n] = $c->progress(); $max = \App\Models\LoyaltyCustomer::VISITS_PER_REWARD; @endphp
                <x-item :title="$c->name" as="h2" :mark="$c->name" class="item--person" :href="route('dashboard.loyalty.customer', $c)" :sub="$c->phone"
                    :facts="[__('loyalty.owner.registered') => fmt_date($c->registered_at, tz: $business->timezone), __('loyalty.owner.last_visit') => $c->visits_max_visited_at ? fmt_date(\Carbon\Carbon::parse($c->visits_max_visited_at), true, $business->timezone) : '—']">
                    @if ($c->status === 'blocked' || $c->isLocked())
                        <x-slot:status>@if ($c->status === 'blocked')<span class="status status-danger">{{ __('loyalty.owner.blocked') }}</span>@else<span class="status status-alert">{{ __('loyalty.owner.locked') }}</span>@endif</x-slot:status>
                    @endif
                    <div>
                        <p class="item__label">{{ __('loyalty.owner.n_of_7', ['n' => $n, 'max' => $max]) }}</p>
                        <span class="points" aria-hidden="true">@for ($i = 1; $i <= $max; $i++)<span @class(['is-on' => $i <= $n])></span>@endfor</span>
                    </div>
                    <x-slot:actions><a href="{{ route('dashboard.loyalty.customer', $c) }}" class="btn btn-quiet btn-sm">{{ __('admin.details') }}<span class="sr-only"> — {{ $c->name }}</span></a></x-slot:actions>
                </x-item>
            @endforeach
        </x-cards>
        <div class="mt-6">{{ $customers->links() }}</div>
    @endif
</x-layouts.owner>
