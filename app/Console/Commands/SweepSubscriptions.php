<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

class SweepSubscriptions extends Command
{
    protected $signature = 'astrea:subscriptions:sweep';

    protected $description = 'Start scheduled subscriptions, send expiry warnings (7 and 3 days), apply grace and lock expired bundles';

    public function handle(SubscriptionService $service): int
    {
        foreach ($service->sweep() as $k => $v) {
            $this->line("$k: $v");
        }

        return self::SUCCESS;
    }
}
