<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Owner decision 2026-12-24: every record is kept. The deletion tool works only when a period is set, and is never scheduled. */
class RetentionTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->travelTo(now()->setDate(2026, 12, 17)->setTime(12, 0));
        $this->business = Business::factory()->create();
    }

    private function visit(string $at): int
    {
        return DB::table('page_visits')->insertGetId([
            'business_id' => $this->business->id, 'source' => 'nfc', 'visited_at' => $at, 'local_date' => substr($at, 0, 10),
            'ip_hash' => str_repeat('a', 64), 'device_hash' => str_repeat('b', 64),
        ]);
    }

    private function click(string $at, ?int $visit = null): void
    {
        DB::table('link_clicks')->insert([
            'business_id' => $this->business->id, 'page_visit_id' => $visit, 'link_type' => 'url', 'link_url' => 'https://example.com',
            'clicked_at' => $at, 'local_date' => substr($at, 0, 10),
        ]);
    }

    private function answer(int $survey, string $at, string $device): void
    {
        DB::table('survey_responses')->insert([
            'business_id' => $this->business->id, 'survey_id' => $survey, 'answers' => '[]', 'rating' => 4,
            'device_hash' => str_pad($device, 64, '0'), 'local_date' => substr($at, 0, 10), 'submitted_at' => $at,
        ]);
    }

    private function draw(string $month, int $entries): int
    {
        $id = DB::table('draws')->insertGetId(['business_id' => $this->business->id, 'month' => $month, 'status' => 'confirmed', 'created_at' => now(), 'updated_at' => now()]);
        $first = null;
        for ($i = 0; $i < $entries; $i++) {
            $entry = DB::table('draw_entries')->insertGetId([
                'business_id' => $this->business->id, 'draw_id' => $id, 'name' => 'Entrant '.$i, 'phone' => '+96170000'.$i,
                'device_hash' => str_pad((string) $i, 64, '0'), 'created_at' => $month.'-10 10:00:00',
            ]);
            $first ??= $entry;
        }
        DB::table('draws')->where('id', $id)->update(['winner_entry_id' => $first, 'entries_at_draw' => $entries]);

        return $id;
    }

    public function test_old_records_are_kept_by_default(): void
    {
        $this->assertNull(config('astrea.retention_months'));
        $this->click('2020-01-01 10:00:00', $this->visit('2020-01-01 10:00:00'));
        $draw = $this->draw('2020-01', 2);

        $this->artisan('astrea:retention:prune')->assertSuccessful();

        $this->assertSame(1, DB::table('page_visits')->count());
        $this->assertSame(1, DB::table('link_clicks')->count());
        $this->assertSame(2, DB::table('draw_entries')->where('draw_id', $draw)->count());
        $this->assertNotNull(DB::table('draws')->find($draw)->winner_entry_id);
        $this->assertFalse(AuditLog::where('action', 'retention.pruned')->exists());
    }

    public function test_with_a_period_set_older_records_are_deleted_and_newer_kept(): void
    {
        config(['astrea.retention_months' => 12]);
        $oldVisit = $this->visit('2025-11-30 10:00:00');
        $this->visit('2025-12-18 10:00:00');
        $this->click('2025-12-01 10:00:00', $oldVisit);
        $this->click('2026-06-01 10:00:00');

        $survey = DB::table('surveys')->insertGetId(['business_id' => $this->business->id, 'questions' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $this->answer($survey, '2025-10-01 10:00:00', 'a');
        $this->answer($survey, '2026-01-05 10:00:00', 'b');

        $oldDraw = $this->draw('2025-11', 3);
        $keptDraw = $this->draw('2025-12', 2); // the cutoff month itself is kept whole

        $this->artisan('astrea:retention:prune')->assertSuccessful();

        $this->assertSame(1, DB::table('page_visits')->count());
        $this->assertSame(1, DB::table('link_clicks')->count());
        $this->assertSame(1, DB::table('survey_responses')->count());
        $this->assertSame(0, DB::table('draw_entries')->where('draw_id', $oldDraw)->count());
        $this->assertSame(2, DB::table('draw_entries')->where('draw_id', $keptDraw)->count());

        // The old draw stays in the history without personal data.
        $draw = DB::table('draws')->find($oldDraw);
        $this->assertNull($draw->winner_entry_id);
        $this->assertSame(3, (int) $draw->entries_at_draw);
        $this->assertNotNull(DB::table('draws')->find($keptDraw)->winner_entry_id);

        $log = AuditLog::where('action', 'retention.pruned')->first();
        $this->assertSame(['link_clicks' => 1, 'page_visits' => 1, 'offer_impressions' => 0, 'push_deliveries' => 0, 'survey_responses' => 1, 'poll_votes' => 0, 'draw_entries' => 3, 'before' => '2025-12-17'], $log->after);
    }

    public function test_loyalty_records_are_not_touched_and_nothing_logged_when_nothing_old(): void
    {
        config(['astrea.retention_months' => 12]);
        $this->visit('2026-12-01 10:00:00');
        $loyalty = DB::table('loyalty_customers')->count();

        $this->artisan('astrea:retention:prune')->assertSuccessful();

        $this->assertSame(1, DB::table('page_visits')->count());
        $this->assertSame($loyalty, DB::table('loyalty_customers')->count());
        $this->assertFalse(AuditLog::where('action', 'retention.pruned')->exists());
    }

    public function test_no_deletion_is_scheduled_and_no_text_promises_one(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())->map->getSummaryForDisplay()->implode(' ');
        $this->assertStringNotContainsString('astrea:retention:prune', $events);
        $this->assertStringContainsString('astrea:backup', $events);
        foreach (['en', 'ar'] as $locale) {
            foreach (['owner.retention_visits', 'owner.retention_survey', 'owner.retention_draw', 'engagement.public.consent'] as $key) {
                $text = __($key, [], $locale);
                $this->assertStringNotContainsString(':n', $text);
                $this->assertDoesNotMatchRegularExpression('/deleted automatically|تلقائي/u', $text);
            }
        }
    }
}
