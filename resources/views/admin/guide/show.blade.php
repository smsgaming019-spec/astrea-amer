<x-layouts.admin :title="$words['title']" :purpose="$words['text']">
    <x-slot:actions>
        <button type="button" class="btn btn-quiet" data-guide-pause data-play="{{ __('guide.play') }}" data-pause="{{ __('guide.pause') }}" hidden>{{ __('guide.pause') }}</button>
        <a href="{{ route($route) }}" class="btn">{{ __('guide.go') }}</a>
    </x-slot:actions>
    @isset ($words['note'])<p class="flash">{{ $words['note'] }}</p>@endisset
    <ol class="guide-steps" role="list" data-guide-steps>
        @foreach ($words['steps'] as $i => $text)
            <li class="guide-step">
                <x-guide.scene :scene="$scenes[$i]" />
                <div class="guide-step__words">
                    <span class="guide-step__n" aria-label="{{ __('guide.step', ['n' => $i + 1]) }}">{{ $i + 1 }}</span>
                    <p>{!! \App\Support\AdminGuide::html($text) !!}</p>
                </div>
            </li>
        @endforeach
    </ol>
</x-layouts.admin>
