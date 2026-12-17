<x-layouts.app :title="__('renewal.title')" :purpose="__('renewal.purpose')">
    @if (session('status'))
        <p class="status" role="status">{{ session('status') }}</p>
    @endif

    <p><strong>{{ $business->label }}</strong></p>
    <p>
        @if ($ended?->expires_at)
            {{ __('renewal.ended_on', ['date' => fmt_date($ended->expires_at, tz: $business->timezone)]) }}
        @else
            {{ __('renewal.ended') }}
        @endif
    </p>
    <p>{{ __('renewal.data_safe') }}</p>
    <p class="hint">{{ __('renewal.how') }}</p>

    @if ($pending)
        <p class="status" role="status">{{ __('renewal.pending', ['date' => fmt_date($pending->created_at, tz: $business->timezone)]) }}</p>
    @else
        <form method="POST" action="{{ route('renewal.request') }}" novalidate>
            @csrf
            <label for="message">{{ __('renewal.message') }}</label>
            <textarea id="message" name="message" rows="3" maxlength="1000" style="width:100%;padding:.7rem;border:1px solid var(--ink);border-radius:0;font:inherit">{{ old('message') }}</textarea>
            <p class="hint">{{ __('renewal.message_hint') }}</p>
            @error('message')<p class="error">{{ $message }}</p>@enderror
            @error('bundle_id')<p class="error">{{ $message }}</p>@enderror
            <button type="submit">{{ __('renewal.request') }}</button>
        </form>
    @endif

    <form method="POST" action="{{ route('logout') }}" style="margin-top:2.5rem">
        @csrf
        <button type="submit" class="link">{{ __('renewal.sign_out') }}</button>
    </form>
</x-layouts.app>
