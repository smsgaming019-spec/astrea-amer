<x-layouts.admin :title="__('guide.title')" :purpose="__('guide.purpose')">
    <div class="guide-search" data-guide-search hidden>
        <x-icon name="search" :size="19" />
        <label class="sr-only" for="guide-q">{{ __('guide.search') }}</label>
        <input id="guide-q" type="search" class="input" placeholder="{{ __('guide.search') }}" autocomplete="off">
    </div>
    <p class="hint" data-guide-none role="status" hidden>{{ __('guide.none') }}</p>
    @foreach ($groups as $group => $guides)
        <section class="guide-group" aria-labelledby="g-{{ $group }}" data-guide-group>
            <h2 id="g-{{ $group }}" class="guide-group__title">{{ __('guide.groups.'.$group) }}</h2>
            <ul @class(['guide-index', 'guide-index--start' => $group === 'start']) role="list" data-cards>
                @foreach ($guides as $key => [$icon, , $scenes])
                    @php $w = __('guide.items')[$key]; @endphp
                    <li data-guide-item="{{ mb_strtolower($w['title'].' '.$w['text'].' '.strip_tags(implode(' ', array_map([\App\Support\AdminGuide::class, 'html'], $w['steps'])))) }}">
                        <a href="{{ route('admin.guide.show', $key) }}" class="guide-link">
                            <span class="guide-link__icon"><x-icon :name="$icon" :size="24" /></span>
                            <span class="min-w-0">
                                <span class="guide-link__title">{{ $w['title'] }}</span>
                                <span class="guide-link__text">{{ $w['text'] }}</span>
                                <span class="guide-link__n">{{ trans_choice('guide.steps_n', count($scenes)) }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-layouts.admin>
