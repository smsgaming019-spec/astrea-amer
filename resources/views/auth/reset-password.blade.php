<x-layouts.app :title="__('astrea.reset_password')" :purpose="__('astrea.reset_password_purpose')">
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label for="email">{{ __('astrea.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username">
        <x-field-error name="email" />

        <label for="password">{{ __('astrea.password') }}</label>
        <input id="password" type="password" name="password" required autocomplete="new-password">
        <p class="hint">{{ __('astrea.password_rules') }}</p>
        <x-field-error name="password" />

        <label for="password_confirmation">{{ __('astrea.password_confirmation') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

        <button type="submit">{{ __('astrea.save_password') }}</button>
    </form>
</x-layouts.app>
