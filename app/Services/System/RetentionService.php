<?php

namespace App\Services\System;

use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Deletes customer and visitor records older than `astrea.retention_months`.
 * Off (owner decision 2026-12-24): the setting is null, so everything is kept
 * and prune() deletes nothing. It is not scheduled.
 *
 * - page_visits / link_clicks: by the moment of the visit or click.
 * - survey_responses: by the moment the answer was sent.
 * - poll_votes: by the moment of the vote (same rule as survey answers).
 * - draw_entries: whole months — entries of draws whose month is older than the period.
 *   The draw itself (month, prize, number of entries) stays; the winner link is cleared.
 * Loyalty records (cards, stamps, prizes) are NOT part of this rule.
 */
class RetentionService
{
    private const CHUNK = 5000;

    public function __construct(private AuditLogger $audit) {}

    /** Null when records are kept without a time limit. */
    public function cutoff(): ?\Illuminate\Support\Carbon
    {
        $months = (int) config('astrea.retention_months');

        return $months > 0 ? now()->subMonthsNoOverflow($months) : null;
    }

    /** @return array<string,int> rows deleted per table */
    public function prune(): array
    {
        $cutoff = $this->cutoff();
        if ($cutoff === null) {
            return [];
        }

        $counts = [
            'link_clicks' => $this->deleteOlder('link_clicks', 'clicked_at', $cutoff),
            'page_visits' => $this->deleteOlder('page_visits', 'visited_at', $cutoff),
            'offer_impressions' => $this->deleteOlder('offer_impressions', 'local_date', $cutoff),
            'push_deliveries' => $this->deleteOlder('push_deliveries', 'created_at', $cutoff),
            'survey_responses' => $this->deleteOlder('survey_responses', 'submitted_at', $cutoff),
            'poll_votes' => $this->deleteOlder('poll_votes', 'voted_at', $cutoff),
            'draw_entries' => $this->pruneDrawEntries($cutoff->format('Y-m')),
        ];

        if (array_sum($counts) > 0) {
            $this->audit->log('retention.pruned', null, after: $counts + ['before' => $cutoff->toDateString()]);
        }

        return $counts;
    }

    private function deleteOlder(string $table, string $column, \DateTimeInterface $cutoff): int
    {
        $total = 0;
        do {
            $n = DB::table($table)->where($column, '<', $cutoff)->limit(self::CHUNK)->delete();
            $total += $n;
        } while ($n === self::CHUNK);

        return $total;
    }

    /** Draw months strictly before the cutoff month (a month is kept whole until it is fully past). */
    private function pruneDrawEntries(string $cutoffMonth): int
    {
        $drawIds = DB::table('draws')->where('month', '<', $cutoffMonth)->pluck('id');
        if ($drawIds->isEmpty()) {
            return 0;
        }

        $total = 0;
        foreach ($drawIds->chunk(500) as $ids) {
            DB::transaction(function () use ($ids, &$total) {
                DB::table('draws')->whereIn('id', $ids)->whereNotNull('winner_entry_id')->update(['winner_entry_id' => null, 'updated_at' => now()]);
                $total += DB::table('draw_entries')->whereIn('draw_id', $ids)->delete();
            });
        }

        return $total;
    }
}
