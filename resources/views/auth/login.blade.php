<x-layouts.app :title="__('astrea.sign_in')" :purpose="__('astrea.sign_in_purpose')">
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <label for="email">{{ __('astrea.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        <x-field-error name="email" />

        <label for="password">{{ __('astrea.password') }}</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
        <x-field-error name="password" />

        <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('astrea.remember_me') }}</label>

        <div class="row">
            <button type="submit">{{ __('astrea.sign_in') }}</button>
            <a href="{{ route('password.request') }}">{{ __('astrea.forgot_password') }}</a>
        </div>
    </form>
</x-layouts.app>
