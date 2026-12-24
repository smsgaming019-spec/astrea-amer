<?php

namespace App\Console\Commands;

use App\Services\System\RetentionService;
use Illuminate\Console\Command;

class PruneRetention extends Command
{
    protected $signature = 'astrea:retention:prune';

    protected $description = 'Delete visits, link clicks, survey answers and draw entries older than astrea.retention_months (off: everything is kept)';

    public function handle(RetentionService $retention): int
    {
        if ($retention->cutoff() === null) {
            $this->info('Records are kept without a time limit. Nothing was deleted.');

            return self::SUCCESS;
        }

        foreach ($retention->prune() as $table => $n) {
            $this->line("$table: $n deleted");
        }

        return self::SUCCESS;
    }
}
