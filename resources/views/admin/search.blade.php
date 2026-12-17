<x-layouts.admin :title="__('admin.search')" :purpose="__('admin.search_purpose')">
    @if (mb_strlen($q) < 2)
        <x-admin.empty :title="__('admin.search_hint_title')" :text="__('admin.search_hint')" />
    @elseif (collect($results)->every->isEmpty())
        <x-admin.empty :title="__('admin.no_results_for', ['q' => $q])" />
    @else
        <div class="space-y-10">
            @if ($results['businesses']->isNotEmpty())
                <section>
                    <h2 class="section-label mb-2">{{ __('admin.businesses') }}</h2>
                    <table class="table"><tbody>
                    @foreach ($results['businesses'] as $b)
                        <tr><td><a href="{{ route('admin.businesses.show', $b) }}" class="font-medium">{{ $b->name_en }}</a></td><td><code>/{{ $b->slug }}</code></td><td><x-admin.status :value="$b->status->value" /></td></tr>
                    @endforeach
                    </tbody></table>
                </section>
            @endif
            @if ($results['users']->isNotEmpty())
                <section>
                    <h2 class="section-label mb-2">{{ __('admin.accounts') }}</h2>
                    <table class="table"><tbody>
                    @foreach ($results['users'] as $u)
                        <tr><td>@if($u->isSuperAdmin()){{ $u->name }}@else<a href="{{ route('admin.accounts.edit', $u) }}" class="font-medium">{{ $u->name }}</a>@endif</td><td>{{ $u->email }}</td><td>{{ __('admin.role.'.$u->role->value) }}</td><td>{{ $u->business?->label ?? '—' }}</td></tr>
                    @endforeach
                    </tbody></table>
                </section>
            @endif
            @if ($results['invoices']->isNotEmpty())
                <section>
                    <h2 class="section-label mb-2">{{ __('admin.invoices') }}</h2>
                    @include('admin.invoices._table', ['invoices' => $results['invoices'], 'businessNames' => $businessNames])
                </section>
            @endif
        </div>
    @endif
</x-layouts.admin>
