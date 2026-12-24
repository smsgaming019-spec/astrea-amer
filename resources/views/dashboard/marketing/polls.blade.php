{{-- Owner · Polls: questions customers answer from the website. One poll is open at a time. --}}
<x-layouts.owner :title="__('marketing.nav.polls')" :purpose="__('polls.purpose')">
    <x-slot:actions><a href="{{ route('dashboard.marketing.polls.create') }}" class="btn">{{ __('polls.new') }}</a></x-slot:actions>
    @include('dashboard.marketing._nav')
    @if ($polls->isEmpty())
        <x-admin.empty :title="__('polls.none')" :text="__('polls.none_text')" />
    @else
        <x-cards>
            @foreach ($polls as $p)
                @php $state = $p->state(); @endphp
                <x-item :title="$p->label" as="h2" :href="route('dashboard.marketing.polls.edit', $p)" :figure="number_format($p->votes_count)" :unit="__('polls.votes')">
                    <x-slot:status>@include('dashboard.marketing._state', ['state' => ['open' => 'live', 'closed' => 'completed', 'draft' => 'draft'][$state]])</x-slot:status>
                    <p class="item__note">{{ trans_choice('polls.options_n', count($p->options), ['n' => count($p->options)]) }}@if ($p->closes_at) · {{ __('polls.closes', ['when' => fmt_date($p->closes_at, true, $business->timezone)]) }}@endif</p>
                    <x-slot:actions><a href="{{ route('dashboard.marketing.polls.edit', $p) }}" class="btn btn-quiet btn-sm">{{ __('admin.open') }}<span class="sr-only"> — {{ $p->label }}</span></a></x-slot:actions>
                </x-item>
            @endforeach
        </x-cards>
        <p class="hint mt-4">{{ __('polls.list_hint') }}</p>
    @endif
</x-layouts.owner>
