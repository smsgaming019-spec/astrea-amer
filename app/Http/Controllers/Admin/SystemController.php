<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Backup;
use App\Services\AuditLogger;
use App\Services\System\BackupService;
use App\Services\System\HealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Super Admin: system health and backups. */
class SystemController extends Controller
{
    public function __construct(private BackupService $backups, private AuditLogger $audit) {}

    public function health(HealthService $health): View
    {
        return view('admin.system.health', ['checks' => $health->checks(), 'facts' => $health->facts()]);
    }

    public function backups(): View
    {
        return view('admin.system.backups', [
            'backups' => Backup::query()->with('trigger:id,name')->latest('id')->paginate(30),
            'keepDays' => (int) config('astrea.backups.keep_days'),
            'location' => config('astrea.backups.path'),
        ]);
    }

    public function runBackup(Request $request): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', 'in:'.implode(',', Backup::TYPES)]]);

        // One manual backup at a time per type.
        abort_if(Backup::query()->where('type', $data['type'])->where('status', 'running')->where('started_at', '>', now()->subMinutes(30))->exists(), 409, __('admin.backup_running'));

        $backup = $this->backups->run($data['type'], $request->user());

        return $backup->status === 'done'
            ? back()->with('success', __('admin.backup_done', ['n' => $backup->id]))
            : back()->with('error', __('admin.backup_failed', ['error' => $backup->error]));
    }

    public function download(Request $request, Backup $backup): BinaryFileResponse
    {
        abort_unless($backup->status === 'done' && $backup->fileExists(), 404);
        $this->audit->log('backup.downloaded', $backup, after: ['type' => $backup->type], actor: $request->user());

        $response = response()->download($backup->absolutePath(), $backup->path);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
