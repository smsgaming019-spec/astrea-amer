<x-layouts.admin :title="__('admin.subscriptions')" :purpose="__('admin.subscriptions_purpose')">
    <x-slot:actions><a href="{{ route('admin.subscriptions.create') }}" class="btn">{{ __('admin.new_subscription') }}</a></x-slot:actions>

    <nav class="flex flex-wrap gap-5 mb-6 text-[13px]" aria-label="{{ __('admin.filter') }}">
        <a href="{{ route('admin.subscriptions.index') }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => ! $status && ! $filter, 'text-mute' => $status || $filter])>{{ __('admin.all') }}</a>
        <a href="{{ route('admin.subscriptions.index', ['filter' => 'expiring']) }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => $filter === 'expiring', 'text-mute' => $filter !== 'expiring'])>{{ __('admin.expiring_7d') }}</a>
        @foreach (['active', 'grace', 'scheduled', 'expired', 'cancelled'] as $s)
            <a href="{{ route('admin.subscriptions.index', ['status' => $s]) }}" @class(['no-underline', 'font-semibold border-b-2 border-ink' => $status === $s, 'text-mute' => $status !== $s])>{{ __('admin.status.'.$s) }}</a>
        @endforeach
    </nav>

    @include('admin.subscriptions._table', ['subs' => $subs])
    <div class="mt-6">{{ $subs->links() }}</div>
    <p class="hint mt-6">{{ __('admin.stages_explainer') }}</p>
</x-layouts.admin>
