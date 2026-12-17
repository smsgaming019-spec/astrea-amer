<x-layouts.app :title="__('astrea.security')" :purpose="__('astrea.security_purpose')">
    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    @if (! $user->two_factor_secret)
        <p>{{ __('astrea.two_factor_off') }}</p>
        <form method="POST" action="{{ route('two-factor.enable') }}">
            @csrf
            <button type="submit">{{ __('astrea.two_factor_enable') }}</button>
        </form>
    @elseif (! $user->two_factor_confirmed_at)
        <p>{{ __('astrea.two_factor_pending') }}</p>
        <div aria-hidden="true">{!! $user->twoFactorQrCodeSvg() !!}</div>
        <form method="POST" action="{{ route('two-factor.confirm') }}" novalidate>
            @csrf
            <label for="code">{{ __('astrea.code') }}</label>
            <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required>
            <button type="submit">{{ __('astrea.verify') }}</button>
        </form>
    @else
        <p>{{ __('astrea.two_factor_on') }}</p>
        <h2>{{ __('astrea.recovery_codes') }}</h2>
        <p class="hint">{{ __('astrea.recovery_codes_note') }}</p>
        <ul>
            @foreach ($user->recoveryCodes() as $code)
                <li><code>{{ $code }}</code></li>
            @endforeach
        </ul>
        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
            @csrf
            <button type="submit">{{ __('astrea.regenerate_codes') }}</button>
        </form>
        @unless ($user->isSuperAdmin())
            <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="{{ __('astrea.two_factor_disable_confirm') }}">
                @csrf
                @method('DELETE')
                <button type="submit">{{ __('astrea.two_factor_disable') }}</button>
            </form>
        @endunless
    @endif

    <p style="margin-top:2rem"><a href="{{ route('home') }}">←</a></p>
</x-layouts.app>
