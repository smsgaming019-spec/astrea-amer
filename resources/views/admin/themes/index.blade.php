<x-layouts.admin :title="__('marketing.admin.title')" :purpose="__('marketing.admin.purpose')">
    <x-slot:actions><a href="{{ route('admin.themes.create') }}" class="btn">{{ __('marketing.admin.new') }}</a></x-slot:actions>
    <x-cards>
        @foreach ($themes as $t)
            @php $c = $t->tokens['colors'] ?? []; @endphp
            <x-item :title="$t->label" as="h2" :href="route('admin.themes.edit', $t)" :sub="$t->key" class="item--theme"
                :facts="[__('marketing.admin.style') => __('marketing.admin.font.'.($t->tokens['font'] ?? 'sans')).' · '.__('marketing.admin.links.'.($t->tokens['links'] ?? 'card'))]">
                <x-slot:status><span @class(['status', 'status-on' => $t->is_active, 'status-off' => ! $t->is_active])>{{ $t->is_active ? __('marketing.admin.active') : __('marketing.admin.inactive') }}</span></x-slot:status>
                <span class="swatch" aria-hidden="true"><span style="background: {{ $c['background'] ?? '#fff' }}"></span><span style="background: {{ $c['text'] ?? '#000' }}"></span><span style="background: {{ $c['accent'] ?? '#000' }}"></span></span>
                <x-slot:actions><a href="{{ route('admin.themes.edit', $t) }}" class="btn btn-quiet btn-sm">{{ __('admin.edit') }}<span class="sr-only"> — {{ $t->label }}</span></a></x-slot:actions>
            </x-item>
        @endforeach
    </x-cards>
    <p class="hint mt-6">{{ __('marketing.admin.html_note') }}</p>
</x-layouts.admin>
