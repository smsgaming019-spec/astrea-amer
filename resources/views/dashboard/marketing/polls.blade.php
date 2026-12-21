{{-- Owner · Polls: questions customers answer from the website. One poll is open at a time. --}}
<x-layouts.owner :title="__('marketing.nav.polls')" :purpose="__('polls.purpose')">
    @include('dashboard.marketing._nav')
    <p class="mb-6"><a href="{{ route('dashboard.marketing.polls.create') }}" class="btn">{{ __('polls.new') }}</a></p>
    @if ($polls->isEmpty())
        <x-admin.empty :title="__('polls.none')" :text="__('polls.none_text')" />
    @else
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('polls.question') }}</th><th class="num">{{ __('polls.votes') }}</th><th>{{ __('polls.status') }}</th></tr></thead>
            <tbody>
            @foreach ($polls as $p)
                @php $state = $p->state(); @endphp
                <tr>
                    <td><a href="{{ route('dashboard.marketing.polls.edit', $p) }}" class="font-medium">{{ $p->label }}</a>
                        <span class="block text-[12px] text-mute">{{ trans_choice('polls.options_n', count($p->options), ['n' => count($p->options)]) }}@if ($p->closes_at) · {{ __('polls.closes', ['when' => fmt_date($p->closes_at, true, $business->timezone)]) }}@endif</span></td>
                    <td class="num">{{ number_format($p->votes_count) }}</td>
                    <td>@include('dashboard.marketing._state', ['state' => ['open' => 'live', 'closed' => 'completed', 'draft' => 'draft'][$state]])</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <p class="hint mt-4">{{ __('polls.list_hint') }}</p>
    @endif
</x-layouts.owner>
