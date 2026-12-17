<x-layouts.admin :title="__('admin.health_title')" :purpose="__('admin.health_purpose')">
    @php $counts = collect($checks)->countBy('state'); @endphp
    <section aria-label="{{ __('admin.key_figures') }}" class="grid grid-cols-3 border-t border-ink max-w-xl">
        @foreach (['ok', 'warn', 'fail'] as $state)
            <div class="py-6 pe-6">
                <span @class(['figure block', 'text-signal' => $state === 'warn' && ($counts[$state] ?? 0), 'text-danger' => $state === 'fail' && ($counts[$state] ?? 0)])>{{ $counts[$state] ?? 0 }}</span>
                <span class="block mt-2 text-[12px] text-mute">{{ __('admin.health.state.'.$state) }}</span>
            </div>
        @endforeach
    </section>

    <table class="table mt-8">
        <thead><tr><th>{{ __('admin.health.check') }}</th><th>{{ __('admin.health.result') }}</th><th>{{ __('admin.details') }}</th></tr></thead>
        <tbody>
        @foreach ($checks as $c)
            <tr data-check="{{ $c['key'] }}" data-state="{{ $c['state'] }}">
                <td class="whitespace-nowrap">{{ __('admin.health.name.'.$c['key']) }}</td>
                <td><span @class(['status', 'status-on' => $c['state'] === 'ok', 'status-alert' => $c['state'] === 'warn', 'status-danger' => $c['state'] === 'fail'])>{{ __('admin.health.state.'.$c['state']) }}</span></td>
                <td class="text-[13px] text-mute">{{ $c['detail'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h2 class="section-label mt-12 mb-3">{{ __('admin.health.facts') }}</h2>
    <dl class="grid grid-cols-[auto_1fr] gap-x-8 gap-y-2 text-[13px] max-w-xl">
        @foreach ($facts as $k => $v)
            <dt class="text-mute">{{ __('admin.health.fact.'.$k) }}</dt><dd class="tabular-nums break-all">{{ $v }}</dd>
        @endforeach
    </dl>
    <p class="hint mt-8">{{ __('admin.health_note') }}</p>
</x-layouts.admin>
