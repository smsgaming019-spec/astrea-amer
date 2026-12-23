{{-- Times shown, times opened and the rate, per offer. Real counts only. --}}
@if (empty($rows))
    <p class="py-3 text-[14px] text-mute">{{ __('nfc.a.no_offers') }}</p>
@else
    <div class="overflow-x-auto"><table class="table">
        <thead><tr><th>{{ __('marketing.offer') }}</th><th class="num">{{ __('nfc.a.shown') }}</th><th class="num">{{ __('nfc.a.opened') }}</th><th class="num">{{ __('nfc.a.rate') }}</th></tr></thead>
        <tbody>
        @foreach ($rows as $row)
            <tr><td>{{ $row['name'] }}</td><td class="num">{{ number_format($row['shown']) }}</td><td class="num">{{ $row['linked'] || $row['opened'] ? number_format($row['opened']) : __('nfc.a.no_link') }}</td><td class="num">{{ $row['rate'] !== null && ($row['linked'] || $row['opened']) ? $row['rate'].'%' : '–' }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
    <p class="hint">{{ __('nfc.a.offers_hint') }}</p>
@endif
