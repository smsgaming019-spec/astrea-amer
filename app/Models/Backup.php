<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One automatic or manual backup (platform-level, never tenant-scoped). */
class Backup extends Model
{
    public const TYPES = ['database', 'files'];

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime', 'finished_at' => 'datetime', 'restored_at' => 'datetime',
            'size' => 'integer',
        ];
    }

    public function trigger()
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }

    public function absolutePath(): ?string
    {
        return $this->path ? rtrim(config('astrea.backups.path'), '\\/').DIRECTORY_SEPARATOR.$this->path : null;
    }

    public function fileExists(): bool
    {
        $path = $this->absolutePath();

        return $path !== null && is_file($path);
    }
}
