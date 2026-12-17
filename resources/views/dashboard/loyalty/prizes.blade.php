<x-layouts.owner :title="__('loyalty.owner.nav.prizes')" :purpose="__('loyalty.owner.prizes_purpose')">
    @include('dashboard.loyalty._nav')
    @php
        $rows = old('prizes', $prizes->map(fn ($p) => ['id' => $p->id, 'name_en' => $p->name_en, 'name_ar' => $p->name_ar, 'probability' => number_format($p->probability_bp / 100, 2, '.', ''), 'stock' => $p->stock_total, 'remaining' => $p->stock_remaining, 'is_no_prize' => $p->is_no_prize, 'is_active' => $p->is_active])->all());
        $rows = array_values($rows);
        while (count($rows) < min(\App\Models\Prize::MAX, max(4, count($rows) + 2))) { $rows[] = ['id' => null, 'name_en' => '', 'name_ar' => '', 'probability' => '0', 'stock' => null, 'is_no_prize' => false, 'is_active' => true]; }
    @endphp
    @error('prizes')<div class="flash flash-error" role="alert">{{ $message }}</div>@enderror
    <form method="POST" action="{{ route('dashboard.loyalty.prizes.save') }}" data-prizes>
        @csrf @method('PUT')
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>{{ __('loyalty.owner.prize_en') }}</th><th>{{ __('loyalty.owner.prize_ar') }}</th><th>{{ __('loyalty.owner.probability') }}</th><th>{{ __('loyalty.owner.stock') }}</th><th>{{ __('loyalty.owner.no_prize') }}</th><th>{{ __('loyalty.owner.active') }}</th></tr></thead>
            <tbody>
            @foreach ($rows as $i => $r)
                <tr>
                    <td><input type="hidden" name="prizes[{{ $i }}][id]" value="{{ $r['id'] ?? '' }}"><input name="prizes[{{ $i }}][name_en]" value="{{ $r['name_en'] ?? '' }}" maxlength="80" class="input py-1.5 min-w-36" aria-label="{{ __('loyalty.owner.prize_en') }} {{ $i + 1 }}"></td>
                    <td><input name="prizes[{{ $i }}][name_ar]" value="{{ $r['name_ar'] ?? '' }}" maxlength="80" dir="rtl" class="input py-1.5 min-w-36" aria-label="{{ __('loyalty.owner.prize_ar') }} {{ $i + 1 }}"></td>
                    <td><input name="prizes[{{ $i }}][probability]" value="{{ $r['probability'] ?? '0' }}" inputmode="decimal" class="input py-1.5 w-24 num" data-prob aria-label="{{ __('loyalty.owner.probability') }} {{ $i + 1 }}"> %</td>
                    <td><input name="prizes[{{ $i }}][stock]" value="{{ $r['stock'] ?? '' }}" inputmode="numeric" class="input py-1.5 w-24 num" placeholder="∞" aria-label="{{ __('loyalty.owner.stock') }} {{ $i + 1 }}">
                        @if (isset($r['remaining']) && $r['stock'] !== null)<span class="block text-[12px] text-mute">{{ __('loyalty.owner.remaining', ['n' => $r['remaining']]) }}</span>@endif</td>
                    <td><input type="hidden" name="prizes[{{ $i }}][is_no_prize]" value="0"><input type="checkbox" name="prizes[{{ $i }}][is_no_prize]" value="1" @checked(! empty($r['is_no_prize'])) aria-label="{{ __('loyalty.owner.no_prize') }} {{ $i + 1 }}"></td>
                    <td><input type="hidden" name="prizes[{{ $i }}][is_active]" value="0"><input type="checkbox" name="prizes[{{ $i }}][is_active]" value="1" data-active @checked(! empty($r['is_active'])) aria-label="{{ __('loyalty.owner.active') }} {{ $i + 1 }}"></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        <p class="mt-4 text-[14px]">{{ __('loyalty.owner.total') }} <strong class="num" data-total>—</strong> % <span class="text-mute">({{ __('loyalty.owner.must_be_100') }})</span></p>
        <p class="hint mt-2">{{ __('loyalty.owner.prizes_hint') }}</p>
        <button type="submit" class="btn mt-6">{{ __('loyalty.owner.save_prizes') }}</button>
    </form>
    <script>
        (() => {
            const f = document.querySelector('[data-prizes]'), out = f.querySelector('[data-total]');
            const sum = () => { let t = 0; f.querySelectorAll('tbody tr').forEach((tr) => { if (tr.querySelector('[data-active]').checked) t += Math.round(parseFloat(tr.querySelector('[data-prob]').value || 0) * 100); }); out.textContent = (t / 100).toFixed(2); out.classList.toggle('text-danger', t !== 10000); };
            f.addEventListener('input', sum); sum();
        })();
    </script>
</x-layouts.owner>
