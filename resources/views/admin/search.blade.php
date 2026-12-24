<x-layouts.admin :title="__('admin.search')" :purpose="__('admin.search_purpose')">
    @if (mb_strlen($q) < 2)
        <x-admin.empty :title="__('admin.search_hint_title')" :text="__('admin.search_hint')" />
    @elseif (collect($results)->every->isEmpty())
        <x-admin.empty :title="__('admin.no_results_for', ['q' => $q])" />
    @else
        <div class="space-y-12">
            @if ($results['businesses']->isNotEmpty())
                <div>
                    <h2 class="section-title mb-4">{{ __('admin.businesses') }}</h2>
                    <x-cards>
                        @foreach ($results['businesses'] as $b)
                            <x-item :title="$b->label" :mark="$b->label" :href="route('admin.businesses.show', $b)" :sub="'/'.$b->slug">
                                <x-slot:status><x-admin.status :value="$b->status->value" /></x-slot:status>
                                <x-slot:actions><a href="{{ route('admin.businesses.show', $b) }}" class="btn btn-quiet btn-sm">{{ __('admin.details') }}<span class="sr-only"> — {{ $b->label }}</span></a></x-slot:actions>
                            </x-item>
                        @endforeach
                    </x-cards>
                </div>
            @endif
            @if ($results['users']->isNotEmpty())
                <div>
                    <h2 class="section-title mb-4">{{ __('admin.accounts') }}</h2>
                    <x-cards>
                        @foreach ($results['users'] as $u)
                            <x-item :title="$u->name" :mark="$u->name" class="item--person" :href="$u->isSuperAdmin() ? null : route('admin.accounts.edit', $u)" :sub="$u->email"
                                :facts="[__('admin.role_label') => __('admin.role.'.$u->role->value), __('admin.business') => $u->business?->label]" />
                        @endforeach
                    </x-cards>
                </div>
            @endif
            @if ($results['invoices']->isNotEmpty())
                <div>
                    <h2 class="section-title mb-4">{{ __('admin.invoices') }}</h2>
                    @include('admin.invoices._table', ['invoices' => $results['invoices'], 'businessNames' => $businessNames])
                </div>
            @endif
        </div>
    @endif
</x-layouts.admin>
