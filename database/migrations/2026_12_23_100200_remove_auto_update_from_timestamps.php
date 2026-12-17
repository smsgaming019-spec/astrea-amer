<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * MariaDB/MySQL with explicit_defaults_for_timestamp=OFF silently gives the first NOT NULL
 * TIMESTAMP column of a table "DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP", so the value
 * was overwritten on every update (e.g. a subscription's start date). Remove the auto-update.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'admin_previews' => 'started_at',
        'backups' => 'started_at',
        'initial_password_tokens' => 'expires_at',
        'link_clicks' => 'clicked_at',
        'page_visits' => 'visited_at',
        'subscriptions' => 'starts_at',
    ];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        foreach (self::COLUMNS as $table => $column) {
            DB::statement("ALTER TABLE `$table` MODIFY `$column` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
        }
    }

    public function down(): void
    {
        // Intentionally not restoring the faulty auto-update behaviour.
    }
};
