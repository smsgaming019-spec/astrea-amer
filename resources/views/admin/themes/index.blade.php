<x-layouts.admin :title="__('marketing.admin.title')" :purpose="__('marketing.admin.purpose')">
    <p class="mb-6"><a href="{{ route('admin.themes.create') }}" class="btn">{{ __('marketing.admin.new') }}</a></p>
    <table class="table">
        <thead><tr><th></th><th>{{ __('marketing.admin.name') }}</th><th>{{ __('marketing.admin.key') }}</th><th>{{ __('marketing.admin.style') }}</th><th>{{ __('marketing.status') }}</th></tr></thead>
        <tbody>
        @foreach ($themes as $t)
            @php $c = $t->tokens['colors'] ?? []; @endphp
            <tr>
                <td class="w-20"><span class="flex h-8 w-16 border border-rule" aria-hidden="true"><span class="flex-1" style="background: {{ $c['background'] ?? '#fff' }}"></span><span class="w-3" style="background: {{ $c['text'] ?? '#000' }}"></span><span class="w-3" style="background: {{ $c['accent'] ?? '#000' }}"></span></span></td>
                <td><a href="{{ route('admin.themes.edit', $t) }}" class="font-medium">{{ $t->label }}</a></td>
                <td class="text-[13px] text-mute" dir="ltr">{{ $t->key }}</td>
                <td class="text-[13px]">{{ __('marketing.admin.font.'.($t->tokens['font'] ?? 'sans')) }} · {{ __('marketing.admin.links.'.($t->tokens['links'] ?? 'line')) }}</td>
                <td><span @class(['status', 'status-on' => $t->is_active, 'status-off' => ! $t->is_active])>{{ $t->is_active ? __('marketing.admin.active') : __('marketing.admin.inactive') }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="hint mt-4">{{ __('marketing.admin.html_note') }}</p>
</x-layouts.admin>
