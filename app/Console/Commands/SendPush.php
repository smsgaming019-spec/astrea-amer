<?php

namespace App\Console\Commands;

use App\Services\Push\PushService;
use Illuminate\Console\Command;

class SendPush extends Command
{
    protected $signature = 'astrea:push:send';

    protected $description = 'Send the customer notifications whose time has come';

    public function handle(PushService $push): int
    {
        $this->line($push->sendDue().' sent');

        return self::SUCCESS;
    }
}
