<x-layouts.owner :title="__('owner.nav_analytics')" :purpose="__('nfc.a.purpose')">
    <x-analytics.report :a="$a" :action="route('dashboard.analytics')" :csv="route('dashboard.analytics.csv')" />
</x-layouts.owner>
