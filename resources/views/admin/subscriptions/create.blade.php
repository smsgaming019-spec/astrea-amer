<x-layouts.admin :title="__('admin.new_subscription')" :purpose="__('admin.new_subscription_purpose')">
    @if ($businesses->isEmpty())
        <x-admin.empty :title="__('admin.no_active_businesses')" :text="__('admin.no_active_businesses_text')" />
    @else
        @php
            $selected = $businesses->firstWhere('id', old('business_id', $selectedBusiness)) ?? $businesses->first();
        @endphp
        <form method="POST" action="{{ route('admin.subscriptions.store') }}" class="max-w-xl" data-confirm="{{ __('admin.confirm_create_subscription') }}" novalidate>
            @csrf
            <x-admin.field name="business_id" :label="__('admin.business')" required :value="$selected->id" :options="$businesses->pluck('name_en', 'id')->all()" />
            <x-admin.field name="bundle_id" :label="__('admin.plan')" required :value="$selectedBundle" :options="$bundles->mapWithKeys(fn ($b) => [$b->id => $b->label.' · '.trans_choice('plans.benefits_count', \App\Support\PlanCatalog::benefitCount($b->key), ['count' => \App\Support\PlanCatalog::benefitCount($b->key)])])->all()" :hint="__('admin.plan_replaces_hint')" />
            @include('admin.subscriptions._fields', ['prices' => $prices, 'currency' => $selected->currency, 'tz' => $selected->timezone])
            <div class="mt-8 flex gap-3">
                <button type="submit" class="btn">{{ __('admin.create_subscription') }}</button>
                <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-quiet">{{ __('admin.cancel') }}</a>
            </div>
        </form>
    @endif
</x-layouts.admin>
