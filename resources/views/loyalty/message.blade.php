{{-- Opened from a notification: the offer in the owner's font and colours. A drawn picture only repeats the words, so it is not shown here. --}}
@php $look = $message->look; @endphp
<x-loyalty-layout :business="$business" :colors="$colors" :logo="$logo" :title="$message->title" :js="false">
    @vite('resources/css/push.css')
    <article class="offer" style="margin-top: 1.5rem; --of-bg: {{ $look['background'] }}; --of-text: {{ $look['text'] }}; --of-font: {{ \App\Models\PushMessage::FONTS[$look['font']] }}" dir="auto">
        @if ($look['picture'] === 'photo' && $message->image)<img src="{{ route('media.show', $message->image) }}" alt="">@endif
        <h1 dir="auto">{{ $message->title }}</h1>
        <p dir="auto">{{ $message->body }}</p>
    </article>
    <a class="cta" href="{{ route('loyalty.show', $business->slug) }}">{{ __('push.customer.my_card') }}</a>
    <p class="hint">{{ __('push.customer.stop_hint') }}</p>
</x-loyalty-layout>
