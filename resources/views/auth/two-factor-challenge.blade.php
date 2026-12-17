<x-layouts.app :title="__('astrea.two_factor')" :purpose="__('astrea.two_factor_challenge_purpose')">
    <form method="POST" action="{{ route('two-factor.login.store') }}" novalidate>
        @csrf
        <label for="code">{{ __('astrea.code') }}</label>
        <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus>
        <x-field-error name="code" />

        <details style="margin-top:1rem">
            <summary>{{ __('astrea.two_factor_use_recovery') }}</summary>
            <label for="recovery_code">{{ __('astrea.recovery_code') }}</label>
            <input id="recovery_code" type="text" name="recovery_code" autocomplete="off">
            <x-field-error name="recovery_code" />
        </details>

        <button type="submit">{{ __('astrea.verify') }}</button>
    </form>
</x-layouts.app>
