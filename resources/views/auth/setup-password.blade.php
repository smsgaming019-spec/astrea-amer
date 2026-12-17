<x-layouts.app :title="__('astrea.setup_password')" :purpose="__('astrea.setup_password_purpose')">
    @if (! $valid)
        <p class="error" role="alert">{{ __('astrea.setup_link_invalid') }}</p>
        <p><a href="{{ route('login') }}">{{ __('astrea.back_to_sign_in') }}</a></p>
    @else
        <form method="POST" action="{{ route('password.setup.store', $token) }}" novalidate>
            @csrf
            <p>{{ $email }}</p>
            <label for="password">{{ __('astrea.password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password">
            <p class="hint">{{ __('astrea.password_rules') }}</p>
            <x-field-error name="password" />

            <label for="password_confirmation">{{ __('astrea.password_confirmation') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">

            <button type="submit">{{ __('astrea.save_password') }}</button>
        </form>
    @endif
</x-layouts.app>
