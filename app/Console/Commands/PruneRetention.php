<?php

namespace App\Console\Commands;

use App\Services\System\RetentionService;
use Illuminate\Console\Command;

class PruneRetention extends Command
{
    protected $signature = 'astrea:retention:prune';

    protected $description = 'Delete visits, link clicks, survey answers and draw entries older than the retention period (12 months)';

    public function handle(RetentionService $retention): int
    {
        foreach ($retention->prune() as $table => $n) {
            $this->line("$table: $n deleted");
        }

        return self::SUCCESS;
    }
}
