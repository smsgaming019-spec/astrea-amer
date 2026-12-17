<x-layouts.admin :title="__('nfc.a.admin_title', ['name' => $business->label])" :purpose="__('nfc.a.purpose')">
    <x-slot:actions><a href="{{ route('admin.businesses.show', $business) }}" class="btn btn-quiet">{{ __('admin.open_business') }}</a></x-slot:actions>
    <x-analytics.report :a="$a" :action="route('admin.businesses.analytics', $business)" :csv="route('admin.businesses.analytics.csv', $business)" />
</x-layouts.admin>
