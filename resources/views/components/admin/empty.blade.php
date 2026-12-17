@props(['title', 'text' => null])
<div class="empty" role="status"><strong>{{ $title }}</strong>@if($text){{ $text }}@endif{{ $slot }}</div>
