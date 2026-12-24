<x-layouts.admin :title="__('admin.subscriptions')" :purpose="__('admin.subscriptions_purpose')">
    <x-slot:actions><a href="{{ route('admin.subscriptions.create') }}" class="btn">{{ __('admin.new_subscription') }}</a></x-slot:actions>

    <x-pill-tabs :label="__('admin.filter')" :tabs="[
        [__('admin.all'), route('admin.subscriptions.index'), ! $status && ! $filter],
        [__('admin.expiring_7d'), route('admin.subscriptions.index', ['filter' => 'expiring']), $filter === 'expiring'],
        ...array_map(fn ($s) => [__('admin.status.'.$s), route('admin.subscriptions.index', ['status' => $s]), $status === $s], ['active', 'grace', 'scheduled', 'expired', 'cancelled']),
    ]" />

    @include('admin.subscriptions._table', ['subs' => $subs])
    <div class="mt-6">{{ $subs->links() }}</div>
    <p class="hint mt-6">{{ __('admin.stages_explainer') }}</p>
</x-layouts.admin>
