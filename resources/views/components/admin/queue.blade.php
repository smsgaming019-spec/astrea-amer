{{-- One "Needs attention" list: title, real count, rows that link to the record, and a clear empty state. --}}
@props(['id', 'title', 'count' => 0, 'more' => null, 'empty', 'emptyText' => null])
<section id="{{ $id }}" class="panel scroll-mt-24" aria-labelledby="{{ $id }}-h">
    <div class="flex items-baseline justify-between gap-3 mb-2">
        <h3 id="{{ $id }}-h" class="font-semibold text-[15px]">{{ $title }} <span class="text-mute font-normal tabular-nums">({{ $count }})</span></h3>
        @if ($count && $more)<a href="{{ $more }}" class="text-[13px] whitespace-nowrap">{{ __('admin.see_all') }}</a>@endif
    </div>
    @if ($count)
        <ul class="divide-y divide-rule">{{ $slot }}</ul>
    @else
        <p class="py-6 text-[13.5px] text-mute" role="status"><span class="text-ink font-medium">{{ $empty }}</span>@if($emptyText) {{ $emptyText }}@endif</p>
    @endif
</section>
