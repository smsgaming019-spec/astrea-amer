<x-layouts.app :title="__('astrea.confirm_password')" :purpose="__('astrea.confirm_password_purpose')">
    <form method="POST" action="{{ route('password.confirm.store') }}" novalidate>
        @csrf
        <label for="password">{{ __('astrea.password') }}</label>
        <input id="password" type="password" name="password" required autofocus autocomplete="current-password">
        <x-field-error name="password" />
        <button type="submit">{{ __('astrea.confirm') }}</button>
    </form>
</x-layouts.app>
