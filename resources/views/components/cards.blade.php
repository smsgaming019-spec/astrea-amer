{{-- A grid of cards, one thing per card. The cards enter one after another when motion is allowed (motion.js). --}}
<ul {{ $attributes->merge(['class' => 'item-grid', 'role' => 'list']) }} data-cards>{{ $slot }}</ul>
