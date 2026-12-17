<x-layouts.owner :title="__('owner.nav_analytics')" :purpose="__('nfc.a.purpose')">
    <x-analytics.report :a="$a" :action="route('dashboard.analytics')" :csv="route('dashboard.analytics.csv')" />
    <p class="hint mt-8">{{ __('owner.retention_visits', ['n' => config('astrea.retention_months')]) }}</p>
</x-layouts.owner>
