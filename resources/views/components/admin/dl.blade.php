@props(['items'])
<dl class="grid grid-cols-[minmax(8rem,auto)_1fr] gap-x-6 gap-y-2 text-[13px]">
    @foreach ($items as $term => $desc)
        <dt class="text-mute">{{ $term }}</dt><dd class="min-w-0 break-words">{{ $desc }}</dd>
    @endforeach
</dl>
