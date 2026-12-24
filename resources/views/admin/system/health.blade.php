<x-layouts.admin :title="__('admin.health_title')" :purpose="__('admin.health_purpose')">
    @php $counts = collect($checks)->countBy('state'); @endphp
    <dl class="figures mb-8" aria-label="{{ __('admin.key_figures') }}">
        @foreach (['ok', 'warn', 'fail'] as $state)
            <div><dt>{{ __('admin.health.state.'.$state) }}</dt><dd @class(['text-signal' => $state === 'warn' && ($counts[$state] ?? 0), 'text-danger' => $state === 'fail' && ($counts[$state] ?? 0)])>{{ $counts[$state] ?? 0 }}</dd></div>
        @endforeach
    </dl>

    <x-cards>
        @foreach ($checks as $c)
            <x-item :title="__('admin.health.name.'.$c['key'])" as="h2" data-check="{{ $c['key'] }}" data-state="{{ $c['state'] }}">
                <x-slot:status><span @class(['status', 'status-on' => $c['state'] === 'ok', 'status-alert' => $c['state'] === 'warn', 'status-danger' => $c['state'] === 'fail'])>{{ __('admin.health.state.'.$c['state']) }}</span></x-slot:status>
                <p class="item__text">{{ $c['detail'] }}</p>
            </x-item>
        @endforeach
    </x-cards>

    <h2 class="section-title mt-12 mb-4">{{ __('admin.health.facts') }}</h2>
    <dl class="figures figures--small">
        @foreach ($facts as $k => $v)
            <div><dt>{{ __('admin.health.fact.'.$k) }}</dt><dd><bdi>{{ $v }}</bdi></dd></div>
        @endforeach
    </dl>
    <p class="hint mt-8">{{ __('admin.health_note') }}</p>
</x-layouts.admin>
