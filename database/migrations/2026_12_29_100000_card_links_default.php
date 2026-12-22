<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Owner decision 2026-12-23: links show as cards (icon square, name, short line, arrow) by default.
 * Moves the three system themes that still use the old "line" style to "card". Reversible: down() puts
 * back "line" only on the themes this migration changed.
 */
return new class extends Migration
{
    private const KEYS = ['astrea-base', 'ink-gold', 'ivory-editorial'];

    public function up(): void
    {
        $this->swap('line', 'card');
    }

    public function down(): void
    {
        $this->swap('card', 'line');
    }

    private function swap(string $from, string $to): void
    {
        foreach (DB::table('themes')->whereIn('key', self::KEYS)->get(['id', 'tokens']) as $theme) {
            $tokens = json_decode((string) $theme->tokens, true) ?: [];
            if (($tokens['links'] ?? null) === $from) {
                $tokens['links'] = $to;
                DB::table('themes')->where('id', $theme->id)->update(['tokens' => json_encode($tokens)]);
            }
        }
    }
};
