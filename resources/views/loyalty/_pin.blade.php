{{-- 4-digit PIN entry with an on-screen pad. Typing works too. The phone never stores it (autocomplete off). --}}
@props(['name' => 'pin', 'label'])
<label class="lbl" for="{{ $name }}">{{ $label }}</label>
<div class="pin" data-pin>
    <input id="{{ $name }}" name="{{ $name }}" type="password" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" minlength="4" required autocomplete="off" class="pin-input" aria-describedby="{{ $name }}-help">
    <div class="pin-dots" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
</div>
<div class="pad" data-pad="{{ $name }}" aria-hidden="true">
    @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $d)<button type="button" tabindex="-1" data-digit="{{ $d }}">{{ $d }}</button>@endforeach
    <span></span><button type="button" tabindex="-1" data-digit="0">0</button><button type="button" tabindex="-1" data-back>⌫</button>
</div>
@error($name)<p class="err" role="alert">{{ $message }}</p>@enderror
