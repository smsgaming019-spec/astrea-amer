<?php

namespace Tests\Feature;

use App\Models\AdminPreview;
use App\Models\AuditLog;
use App\Models\Backup;
use App\Models\Business;
use App\Models\User;
use App\Services\System\BackupService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Phase 7 — system health, backups, audited read-only dashboard preview. */
class SystemTest extends TestCase
{
    use RefreshDatabase;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->tmp = storage_path('framework/testing/system-'.uniqid());
        File::ensureDirectoryExists($this->tmp.'/files/private/media');
        file_put_contents($this->tmp.'/files/private/media/logo.txt', 'original');
        config(['astrea.backups.path' => $this->tmp.'/backups', 'astrea.backups.files_root' => $this->tmp.'/files']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    // ---- Access -------------------------------------------------------------------------------

    public function test_only_super_admin_reaches_system_screens(): void
    {
        $business = Business::factory()->create();
        foreach ([User::factory()->owner($business)->create(), User::factory()->staff($business)->create()] as $user) {
            $this->actingAs($user);
            $this->get(route('admin.system.health'))->assertForbidden();
            $this->get(route('admin.system.backups'))->assertForbidden();
            $this->post(route('admin.system.backups.run'), ['type' => 'database'])->assertForbidden();
            $this->post(route('admin.businesses.dashboard-preview', $business), ['reason' => 'Look'])->assertForbidden();
        }
        auth()->logout();
        $this->get(route('admin.system.backups'))->assertRedirect(route('login'));
    }

    // ---- Health -------------------------------------------------------------------------------

    public function test_health_shows_real_checks(): void
    {
        $this->signInAdmin();
        Cache::forget('astrea:scheduler:last_run');

        $html = $this->get(route('admin.system.health'))->getContent();
        $this->assertStringContainsString('data-check="database" data-state="ok"', $html);
        $this->assertStringContainsString('data-check="migrations" data-state="ok"', $html);
        $this->assertStringContainsString('data-check="scheduler" data-state="fail"', $html);
        $this->assertStringContainsString('data-check="backup" data-state="fail"', $html);

        Cache::forever('astrea:scheduler:last_run', now()->toIso8601String());
        Backup::query()->forceCreate(['type' => 'database', 'status' => 'done', 'path' => 'x.sql.gz', 'size' => 1, 'started_at' => now()->subHour(), 'finished_at' => now()]);
        $html = $this->get(route('admin.system.health'))->getContent();
        $this->assertStringContainsString('data-check="scheduler" data-state="ok"', $html);
        $this->assertStringContainsString('data-check="backup" data-state="ok"', $html);

        Backup::query()->forceCreate(['type' => 'database', 'status' => 'failed', 'error' => 'x', 'started_at' => now(), 'finished_at' => now()]);
        $this->assertStringContainsString('data-check="backup" data-state="warn"', $this->get(route('admin.system.health'))->getContent());
    }

    // ---- Backups ------------------------------------------------------------------------------

    public function test_database_backup_is_a_real_checksummed_dump(): void
    {
        $admin = $this->signInAdmin();

        $this->post(route('admin.system.backups.run'), ['type' => 'database'])->assertRedirect()->assertSessionHas('success');

        $backup = Backup::query()->latest('id')->first();
        $this->assertSame('done', $backup->status);
        $this->assertSame($admin->id, $backup->triggered_by);
        $this->assertTrue($backup->fileExists());
        $this->assertSame(hash_file('sha256', $backup->absolutePath()), $backup->checksum);
        $sql = gzdecode(file_get_contents($backup->absolutePath()));
        $this->assertStringContainsString('CREATE TABLE `businesses`', $sql);
        $this->assertStringNotContainsString((string) config('database.connections.mysql.password') ?: '__none__', $sql);
        $this->assertTrue(app(BackupService::class)->verify($backup));
        $this->assertFileExists($this->tmp.'/backups/.htaccess');
        $this->assertSame([], glob($this->tmp.'/backups/cnf*')); // credentials file removed
        $this->assertTrue(AuditLog::where('action', 'backup.created')->exists());

        $this->get(route('admin.system.backups'))->assertOk()->assertSee(route('admin.system.backups.download', $backup));
        $this->get(route('admin.system.backups.download', $backup))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertTrue(AuditLog::where('action', 'backup.downloaded')->exists());
    }

    public function test_failed_backup_is_recorded_and_shown(): void
    {
        $this->signInAdmin();
        config(['astrea.backups.mysqldump' => $this->tmp.'/missing-mysqldump.exe']);

        $this->post(route('admin.system.backups.run'), ['type' => 'database'])->assertSessionHas('error');
        $backup = Backup::query()->latest('id')->first();
        $this->assertSame('failed', $backup->status);
        $this->assertNull($backup->path);
        $this->assertTrue(AuditLog::where('action', 'backup.failed')->exists());
        $this->post(route('admin.system.backups.run'), ['type' => 'everything'])->assertSessionHasErrors('type');
    }

    public function test_files_backup_and_console_restore_with_confirmation(): void
    {
        $backup = app(BackupService::class)->run('files');
        $this->assertSame('done', $backup->status);

        file_put_contents($this->tmp.'/files/private/media/logo.txt', 'changed');

        // Wrong confirmation → nothing changes.
        $this->artisan('astrea:backup:restore', ['id' => $backup->id])
            ->expectsQuestion('Type RESTORE to continue', 'yes')->assertFailed();
        $this->assertSame('changed', file_get_contents($this->tmp.'/files/private/media/logo.txt'));

        $this->artisan('astrea:backup:restore', ['id' => $backup->id])
            ->expectsQuestion('Type RESTORE to continue', 'RESTORE')->assertSuccessful();
        $this->assertSame('original', file_get_contents($this->tmp.'/files/private/media/logo.txt'));
        $this->assertNotNull($backup->fresh()->restored_at);
        $this->assertSame(2, Backup::where('type', 'files')->where('status', 'done')->count()); // safety backup taken first
    }

    public function test_damaged_backup_is_never_restored(): void
    {
        $backup = app(BackupService::class)->run('files');
        file_put_contents($backup->absolutePath(), 'tampered');

        $this->artisan('astrea:backup:restore', ['id' => $backup->id])->assertFailed();
        $this->assertNull($backup->fresh()->restored_at);
    }

    public function test_prune_keeps_recent_and_minimum(): void
    {
        $service = app(BackupService::class);
        $old = [];
        for ($i = 0; $i < 5; $i++) {
            $b = $service->run('files');
            $b->forceFill(['started_at' => now()->subDays(30 + $i)])->save();
            $old[] = $b;
        }
        $this->assertSame(2, $service->prune()); // 5 old, newest 3 kept
        $this->assertSame(3, Backup::count());
        $this->assertFileDoesNotExist($old[4]->absolutePath());
    }

    public function test_no_timestamp_column_changes_by_itself_on_update(): void
    {
        $auto = \Illuminate\Support\Facades\DB::select("select table_name, column_name from information_schema.columns where table_schema = database() and extra like '%on update%'");
        $this->assertSame([], $auto, 'A timestamp column is overwritten on every update: '.json_encode($auto));

        $business = Business::factory()->create();
        $sub = $this->platform(fn () => \App\Models\Subscription::query()->forceCreate([
            'business_id' => $business->id, 'bundle_id' => null, 'status' => 'active', 'amount' => 0, 'currency' => 'USD', 'period' => 'monthly',
            'starts_at' => now()->subMonths(2)->startOfSecond(), 'expires_at' => now()->addMonth(), 'grace_days' => 3,
        ]));
        $start = $sub->starts_at->toDateTimeString();
        $this->travel(5)->minutes();
        $this->platform(fn () => $sub->forceFill(['grace_days' => 5])->save());
        $this->assertSame($start, $this->platform(fn () => $sub->fresh()->starts_at->toDateTimeString()));
    }

    // ---- Dashboard preview ----------------------------------------------------------------------

    public function test_dashboard_preview_is_audited_and_read_only(): void
    {
        $business = Business::factory()->create(['name_en' => 'Preview Bakery']);
        $owner = User::factory()->owner($business)->create(['name' => 'Rania Owner']);
        $admin = $this->signInAdmin();

        $this->post(route('admin.businesses.dashboard-preview', $business), [])->assertSessionHasErrors('reason');
        $this->post(route('admin.businesses.dashboard-preview', $business), ['reason' => 'Support call #12'])
            ->assertRedirect(route('dashboard.home'));

        $preview = AdminPreview::where('kind', 'dashboard')->firstOrFail();
        $this->assertSame('Support call #12', $preview->reason);
        $this->assertTrue(AuditLog::where('action', 'admin.dashboard_preview_started')->where('business_id', $business->id)->exists());

        $this->get(route('dashboard.home'))->assertOk()->assertSee('Preview Bakery')->assertSee(__('admin.dashboard_preview_end'));

        // Any change is refused before it reaches the controller.
        $before = $business->fresh()->updated_at;
        $this->from(route('dashboard.home'))->post(route('locale', 'ar'))->assertRedirect(); // outside /dashboard: allowed (admin's own)
        $this->from(route('dashboard.home'))->put(route('dashboard.profile.update'), ['name_en' => 'Hacked'])
            ->assertRedirect(route('dashboard.home'))->assertSessionHas('preview_blocked');
        $this->assertSame('Preview Bakery', $business->fresh()->name_en);
        $this->assertEquals($before, $business->fresh()->updated_at);

        // Admin area still works normally during the preview.
        $this->get(route('admin.home'))->assertOk();

        $this->post(route('admin.dashboard-preview.end'))->assertRedirect(route('admin.businesses.show', $business));
        $this->assertNotNull($preview->fresh()->ended_at);
        $this->get(route('dashboard.home'))->assertForbidden();
    }

    public function test_dashboard_preview_expires_and_is_bound_to_its_admin(): void
    {
        $business = Business::factory()->create();
        User::factory()->owner($business)->create();
        $this->signInAdmin();
        $this->post(route('admin.businesses.dashboard-preview', $business), ['reason' => 'Check setup']);

        $this->travel(31)->minutes();
        $this->get(route('dashboard.home'))->assertRedirect(route('admin.businesses.show', $business))->assertSessionHas('error');
        $this->assertNotNull(AdminPreview::where('kind', 'dashboard')->first()->ended_at);

        // Another admin cannot reuse someone else's preview.
        $this->travelBack();
        $this->post(route('admin.businesses.dashboard-preview', $business), ['reason' => 'Again']);
        $state = session(\App\Http\Middleware\AdminDashboardPreview::SESSION_KEY);
        $other = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->actingAs($other)->withSession([\App\Http\Middleware\AdminDashboardPreview::SESSION_KEY => $state])
            ->get(route('dashboard.home'))->assertRedirect();
        $this->get(route('dashboard.home'))->assertForbidden();
    }

    public function test_dashboard_preview_refused_for_inactive_business_or_missing_owner(): void
    {
        $this->signInAdmin();
        $empty = Business::factory()->create();
        $this->post(route('admin.businesses.dashboard-preview', $empty), ['reason' => 'Check'])->assertSessionHas('error');

        $suspended = Business::factory()->create(['status' => 'suspended']);
        User::factory()->owner($suspended)->create();
        $this->post(route('admin.businesses.dashboard-preview', $suspended), ['reason' => 'Check'])->assertSessionHas('error');
        $this->assertSame(0, AdminPreview::where('kind', 'dashboard')->count());
    }

    /** Shared hosting blocks proc_open: a scheduled shell command would never start there. */
    public function test_scheduled_jobs_run_inside_the_scheduler_process(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());
        foreach (['astrea:subscriptions:sweep', 'astrea:push:send', 'astrea:backup database --prune', 'astrea:backup files'] as $job) {
            $event = $events->first(fn ($e) => $e->getSummaryForDisplay() === $job);
            $this->assertInstanceOf(\Illuminate\Console\Scheduling\CallbackEvent::class, $event, $job);
        }
        $this->assertEmpty($events->filter(fn ($e) => $e->command !== null));
    }
}
