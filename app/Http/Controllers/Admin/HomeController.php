<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Business;
use App\Services\Admin\OverviewService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Overview (unified brief part 5), in order of importance:
 * 1 key numbers · 2 action required · 3 trends with date filter · 4 businesses · 5 recent activity.
 * Every number is real and opens the matching filtered list.
 */
class HomeController extends Controller
{
    public const RANGES = ['30d', '90d', '12m', 'year'];

    public function __invoke(Request $request, OverviewService $overview): View
    {
        $data = $request->validate([
            'range' => ['nullable', 'in:'.implode(',', self::RANGES).',custom'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,suspended,archived'],
            'plan' => ['nullable', 'string', 'max:20'],
            'tab' => ['nullable', 'in:'.implode(',', array_keys(OverviewService::ACTIVITY))],
        ]);

        [$range, $from, $to] = $this->period($data);
        $tab = $data['tab'] ?? 'businesses';

        return view('admin.home', [
            'kpi' => $overview->kpis(),
            'act' => $overview->actions($request->user()),
            'an' => $overview->analytics($from, $to),
            'range' => $range,
            'rows' => $overview->businesses($data['q'] ?? null, $data['status'] ?? null, $data['plan'] ?? null),
            'plans' => Bundle::whereNotNull('tier')->orderBy('tier')->get(),
            'filters' => ['q' => $data['q'] ?? '', 'status' => $data['status'] ?? '', 'plan' => $data['plan'] ?? ''],
            'tab' => $tab,
            'activity' => $overview->activity($tab),
            'names' => Business::withTrashed()->get(['id', 'name_en', 'name_ar'])->keyBy('id'),
        ]);
    }

    /** @return array{0: string, 1: CarbonImmutable, 2: CarbonImmutable} */
    private function period(array $data): array
    {
        $today = CarbonImmutable::today();
        if (! empty($data['from']) && ! empty($data['to'])) {
            $from = CarbonImmutable::parse($data['from']);
            $to = CarbonImmutable::parse($data['to']);
            // Keep it to two years so the page stays fast.
            return ['custom', $from->max($to->subYears(2)), $to];
        }

        return match ($data['range'] ?? '12m') {
            '30d' => ['30d', $today->subDays(29), $today],
            '90d' => ['90d', $today->subDays(89), $today],
            'year' => ['year', $today->startOfYear(), $today],
            default => ['12m', $today->subMonths(11)->startOfMonth(), $today],
        };
    }
}
