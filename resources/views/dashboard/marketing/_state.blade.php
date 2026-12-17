@php $tone = ['live' => 'status-on', 'scheduled' => 'status-alert', 'paused' => 'status-alert', 'campaign' => 'status-alert', 'draft' => 'status-off', 'off' => 'status-off', 'ended' => 'status-off', 'completed' => 'status-off', 'cancelled' => 'status-danger'][$state] ?? 'status-off'; @endphp
<span class="status {{ $tone }}">{{ __('marketing.state.'.$state) }}</span>
