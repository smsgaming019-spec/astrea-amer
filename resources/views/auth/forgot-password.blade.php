<x-layouts.app :title="__('astrea.forgot_password')" :purpose="__('astrea.forgot_password_purpose')">
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <label for="email">{{ __('astrea.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        <x-field-error name="email" />
        <div class="row">
            <button type="submit">{{ __('astrea.send_reset_link') }}</button>
            <a href="{{ route('login') }}">{{ __('astrea.back_to_sign_in') }}</a>
        </div>
    </form>
</x-layouts.app>
