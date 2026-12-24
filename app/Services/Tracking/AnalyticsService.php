<?php

namespace App\Services\Tracking;

use App\Models\Business;
use App\Models\Campaign;
use App\Models\LinkClick;
use App\Models\NfcCard;
use App\Models\Offer;
use App\Models\OfferImpression;
use App\Models\PageVisit;
use App\Models\QrCode;
use App\Models\SurveyResponse;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Real counts only, from page_visits and link_clicks, by day in the business's timezone.
 * "Unique devices" is an estimate (same network + same browser on the same day) and is labelled so.
 */
class AnalyticsService
{
    public const MAX_DAYS = 366;

    public function __construct(private TenantContext $tenant)
    {
    }

    /** Validated date range from the request; default: the last 30 days in the business's timezone. */
    public function range(Request $request, Business $business): array
    {
        $today = CarbonImmutable::now($business->timezone ?: config('app.timezone'))->startOfDay();
        $parse = function ($v, $fallback) {
            try {
                return $v ? CarbonImmutable::createFromFormat('!Y-m-d', (string) $v) ?: $fallback : $fallback;
            } catch (\Throwable) {
                return $fallback;
            }
        };
        $to = $parse($request->query('to'), $today);
        $from = $parse($request->query('from'), $to->subDays(29));
        if ($to->gt($today)) {
            $to = $today;
        }
        if ($from->gt($to)) {
            $from = $to;
        }
        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            $from = $to->subDays(self::MAX_DAYS - 1);
        }

        return [$from->toDateString(), $to->toDateString()];
    }

    public function summary(Business $business, string $from, string $to): array
    {
        return $this->tenant->forBusiness($business->id, function () use ($business, $from, $to) {
            $visits = PageVisit::whereBetween('local_date', [$from, $to]);

            $bySource = (clone $visits)->select('source', DB::raw('count(*) as n'))->groupBy('source')->pluck('n', 'source');
            $daily = (clone $visits)->select('local_date', 'source', DB::raw('count(*) as n'))->groupBy('local_date', 'source')->get()
                ->groupBy(fn ($r) => $r->local_date->toDateString());
            $uniquePerDay = (clone $visits)->select('local_date', DB::raw('count(distinct device_hash) as n'))->groupBy('local_date')->get()
                ->mapWithKeys(fn ($r) => [$r->local_date->toDateString() => (int) $r->n]);
            $clicksDaily = LinkClick::whereBetween('local_date', [$from, $to])->select('local_date', DB::raw('count(*) as n'))->groupBy('local_date')->get()
                ->mapWithKeys(fn ($r) => [$r->local_date->toDateString() => (int) $r->n]);

            $days = [];
            foreach (CarbonPeriod::create($from, $to) as $day) {
                $d = $day->toDateString();
                $rows = ($daily[$d] ?? collect())->pluck('n', 'source');
                $days[] = [
                    'date' => $d,
                    'nfc' => (int) ($rows['nfc'] ?? 0), 'qr' => (int) ($rows['qr'] ?? 0), 'direct' => (int) ($rows['direct'] ?? 0),
                    'total' => (int) $rows->sum(), 'unique' => $uniquePerDay[$d] ?? 0, 'clicks' => $clicksDaily[$d] ?? 0,
                ];
            }

            $links = LinkClick::whereBetween('local_date', [$from, $to])
                ->select('link_type', 'link_url', DB::raw('count(*) as n'))->groupBy('link_type', 'link_url')->orderByDesc('n')->limit(20)->get();

            $cards = (clone $visits)->whereNotNull('nfc_card_id')->select('nfc_card_id', 'source', DB::raw('count(*) as n'))->groupBy('nfc_card_id', 'source')->get();
            $qrs = (clone $visits)->whereNotNull('qr_code_id')->select('qr_code_id', DB::raw('count(*) as n'))->groupBy('qr_code_id')->pluck('n', 'qr_code_id');
            $cardModels = NfcCard::whereIn('id', $cards->pluck('nfc_card_id')->unique())->get()->keyBy('id');
            $qrModels = QrCode::whereIn('id', $qrs->keys())->get()->keyBy('id');

            $sources = [];
            foreach ($cards->groupBy('nfc_card_id') as $id => $rows) {
                $card = $cardModels[$id] ?? null;
                $sources[] = ['kind' => 'card', 'name' => $card?->label ?: strtoupper((string) $card?->uid), 'code' => $card?->uid,
                    'nfc' => (int) $rows->where('source', 'nfc')->sum('n'), 'qr' => (int) $rows->where('source', 'qr')->sum('n')];
            }
            foreach ($qrs as $id => $n) {
                $qr = $qrModels[$id] ?? null;
                $sources[] = ['kind' => 'qr', 'name' => $qr?->purpose === 'business_card' ? $qr->title() : $qr?->label, 'code' => $qr?->code, 'nfc' => 0, 'qr' => (int) $n];
            }
            usort($sources, fn ($a, $b) => ($b['nfc'] + $b['qr']) <=> ($a['nfc'] + $a['qr']));

            // Poll votes in the period (real votes only; the editor preview and demos cannot vote).
            $pollIds = \App\Models\PollVote::whereBetween('local_date', [$from, $to])->distinct()->pluck('poll_id');
            $polls = \App\Models\Poll::whereIn('id', $pollIds)->latest('id')->get()->map(function (\App\Models\Poll $poll) use ($from, $to) {
                $r = app(\App\Services\Marketing\PollService::class)->results($poll, $from, $to);

                return ['question' => $poll->label, 'options' => $poll->optionLabels(), 'counts' => $r['counts'], 'total' => $r['total']];
            })->all();

            return [
                'from' => $from, 'to' => $to,
                'previous' => $this->previous($from, $to), 'offers' => $this->offers($from, $to), 'feedback' => $this->feedback($from, $to),
                'total' => (int) $bySource->sum(),
                'nfc' => (int) ($bySource['nfc'] ?? 0), 'qr' => (int) ($bySource['qr'] ?? 0), 'direct' => (int) ($bySource['direct'] ?? 0),
                'clicks' => (int) array_sum(array_column($days, 'clicks')),
                'days' => $days, 'links' => $links, 'sources' => $sources,
                'votes' => (int) array_sum(array_column($polls, 'total')), 'polls' => $polls,
            ];
        });
    }

    /** The same counts for the equally long period just before, for an honest comparison. */
    private function previous(string $from, string $to): array
    {
        $start = CarbonImmutable::parse($from);
        $days = (int) $start->diffInDays(CarbonImmutable::parse($to)) + 1;
        $range = [$start->subDays($days)->toDateString(), $start->subDay()->toDateString()];
        $by = PageVisit::whereBetween('local_date', $range)->select('source', DB::raw('count(*) as n'))->groupBy('source')->pluck('n', 'source');

        return ['from' => $range[0], 'to' => $range[1], 'total' => (int) $by->sum(), 'nfc' => (int) ($by['nfc'] ?? 0), 'qr' => (int) ($by['qr'] ?? 0),
            'direct' => (int) ($by['direct'] ?? 0), 'clicks' => LinkClick::whereBetween('local_date', $range)->count()];
    }

    /** Per offer: times shown on a screen, times its link was opened, and the rate (null when never shown). */
    private function offers(string $from, string $to, ?array $only = null): array
    {
        $shown = OfferImpression::whereBetween('local_date', [$from, $to])->when($only !== null, fn ($q) => $q->whereIn('offer_id', $only))
            ->select('offer_id', DB::raw('sum(shown) as n'))->groupBy('offer_id')->pluck('n', 'offer_id');
        $opened = LinkClick::whereBetween('local_date', [$from, $to])->whereNotNull('offer_id')->when($only !== null, fn ($q) => $q->whereIn('offer_id', $only))
            ->select('offer_id', DB::raw('count(*) as n'))->groupBy('offer_id')->pluck('n', 'offer_id');

        return Offer::whereIn('id', $shown->keys()->merge($opened->keys())->unique())->get()->map(function (Offer $o) use ($shown, $opened) {
            [$s, $c] = [(int) ($shown[$o->id] ?? 0), (int) ($opened[$o->id] ?? 0)];

            return ['name' => $o->label, 'shown' => $s, 'opened' => $c, 'rate' => $s ? round($c * 100 / $s, 1) : null, 'linked' => (bool) ($o->link_url || $o->menu_item_id)];
        })->sortByDesc('shown')->values()->all();
    }

    private function feedback(string $from, string $to): array
    {
        $q = SurveyResponse::whereBetween('local_date', [$from, $to]);

        return ['answers' => (clone $q)->count(), 'average' => ($avg = (clone $q)->avg('rating')) !== null ? round((float) $avg, 1) : null];
    }

    /** What happened on the days a campaign was on (whole days in the business's timezone; a pause is not cut out). */
    public function campaign(Business $business, Campaign $campaign): ?array
    {
        $tz = $business->timezone ?: config('app.timezone');
        $start = $campaign->activated_at && $campaign->activated_at > $campaign->starts_at ? $campaign->activated_at : $campaign->starts_at;
        $end = collect([$campaign->ends_at, $campaign->cancelled_at, now()])->filter()->min();
        if ($start > $end) {
            return null; // has not started
        }
        $from = $start->copy()->setTimezone($tz)->toDateString();
        $to = $end->copy()->setTimezone($tz)->toDateString();

        return $this->tenant->forBusiness($business->id, function () use ($campaign, $from, $to) {
            $offers = $this->offers($from, $to, $campaign->itemIds('offer'));

            return ['from' => $from, 'to' => $to, 'visits' => PageVisit::whereBetween('local_date', [$from, $to])->count(),
                'shown' => array_sum(array_column($offers, 'shown')), 'opened' => array_sum(array_column($offers, 'opened')), 'offers' => $offers];
        });
    }

    /** CSV of the daily rows, ready for a spreadsheet. */
    public function csv(array $summary): string
    {
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so spreadsheet apps read Arabic correctly
        fputcsv($out, ['date', 'nfc_taps', 'qr_scans', 'direct', 'total_visits', 'unique_devices_estimate', 'link_clicks']);
        foreach ($summary['days'] as $d) {
            fputcsv($out, [$d['date'], $d['nfc'], $d['qr'], $d['direct'], $d['total'], $d['unique'], $d['clicks']]);
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }
}
