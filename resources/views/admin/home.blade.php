<x-layouts.app :title="__('astrea.admin_home')" :purpose="__('astrea.admin_home_purpose')">
    <p>{{ __('astrea.signed_in_as', ['name' => auth()->user()->name]) }}</p>
    <p>{{ __('astrea.not_built_yet', ['phase' => 'Phase 2']) }}</p>
    <p><a href="{{ route('account.security') }}">{{ __('astrea.security') }}</a></p>
    <x-sign-out />
</x-layouts.app>
