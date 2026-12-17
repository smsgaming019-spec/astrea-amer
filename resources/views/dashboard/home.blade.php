<x-layouts.app :title="__('astrea.dashboard_home')" :purpose="__('astrea.dashboard_home_purpose')">
    <p>{{ __('astrea.signed_in_as', ['name' => auth()->user()->name]) }} — {{ app()->getLocale() === 'ar' ? ($business->name_ar ?: $business->name_en) : $business->name_en }}</p>
    <p>{{ __('astrea.not_built_yet', ['phase' => 'Phase 3']) }}</p>
    <p><a href="{{ route('account.security') }}">{{ __('astrea.security') }}</a></p>
    <x-sign-out />
</x-layouts.app>
