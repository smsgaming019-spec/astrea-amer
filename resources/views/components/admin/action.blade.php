@props(['action', 'label', 'confirm' => null, 'reason' => false, 'danger' => false, 'method' => 'POST', 'primary' => false])
{{-- A single action button. Destructive actions ask for confirmation and, when required, a reason for the audit log. --}}
<form method="POST" action="{{ $action }}" @if($confirm) data-confirm="{{ $confirm }}" @endif {{ $attributes->merge(['class' => 'flex flex-wrap items-end gap-2']) }}>
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    @if ($reason)
        <label class="block">
            <span class="sr-only">{{ __('admin.reason') }}</span>
            <input type="text" name="reason" required minlength="3" maxlength="255" placeholder="{{ __('admin.reason_placeholder') }}" class="input py-1.5 w-full sm:w-56">
        </label>
    @endif
    {{ $slot }}
    <button type="submit" @class(['btn', 'btn-danger' => $danger, 'btn-quiet' => ! $danger && ! $primary])>{{ $label }}</button>
</form>
