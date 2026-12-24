@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'options' => null, 'placeholder' => null, 'step' => null, 'uid' => null])
@php
    $id = $uid ?? 'f_'.str_replace(['[', ']', '.'], '_', $name);
    $dot = str_replace(['[', ']'], ['.', ''], $name);
    $current = old($dot, $value);
    $invalid = $errors->has($dot);
    $described = trim(($hint ? $id.'_hint ' : '').($invalid ? $id.'_error' : ''));
    $aria = 'aria-invalid='.($invalid ? '"true"' : '"false"').($described ? ' aria-describedby="'.$described.'"' : '');
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="text-signal" aria-hidden="true">*</span>@endif</label>
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" class="input" @required($required) {!! $aria !!} {{ $attributes }}>
            @foreach ($options as $optValue => $optLabel)
                <option value="{{ $optValue }}" @selected((string) $current === (string) $optValue)>{{ $optLabel }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="3" class="input" @required($required) {!! $aria !!} {{ $attributes }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" class="input" @required($required) @if($placeholder) placeholder="{{ $placeholder }}" @endif @if($step) step="{{ $step }}" @endif {!! $aria !!} {{ $attributes }}>
    @endif
    @if ($hint)<p class="hint" id="{{ $id }}_hint">{{ $hint }}</p>@endif
    @error($dot)<p class="error" id="{{ $id }}_error">{{ $message }}</p>@enderror
</div>
