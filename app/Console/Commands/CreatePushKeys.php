<?php

namespace App\Console\Commands;

use App\Services\Push\WebPush;
use Illuminate\Console\Command;

/** Run once per server. New keys would silence every phone that already said yes, so existing keys are never replaced. */
class CreatePushKeys extends Command
{
    protected $signature = 'astrea:push:keys';

    protected $description = 'Create the notification keys of this server in .env (only if there are none)';

    public function handle(): int
    {
        $file = $this->laravel->environmentFilePath();
        $env = (string) file_get_contents($file);
        if (WebPush::configured() || preg_match('/^ASTREA_PUSH_PRIVATE_KEY=.+$/m', $env)) {
            $this->warn('Keys already exist. Nothing changed.');

            return self::SUCCESS;
        }
        $k = WebPush::newKeys();
        $env = rtrim((string) preg_replace('/^ASTREA_PUSH_(PUBLIC|PRIVATE)_KEY=.*\R?/m', '', $env));
        file_put_contents($file, $env.PHP_EOL.PHP_EOL.'ASTREA_PUSH_PUBLIC_KEY='.WebPush::encode($k['public']).PHP_EOL.'ASTREA_PUSH_PRIVATE_KEY='.WebPush::encode($k['private']).PHP_EOL);
        $this->info('Keys created in .env. Keep them: with new keys every customer has to agree again.');

        return self::SUCCESS;
    }
}
