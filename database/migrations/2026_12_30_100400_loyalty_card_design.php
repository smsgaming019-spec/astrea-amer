<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Owner request 2026-12-23: every business has its own loyalty card design (App\Support\CardDesign). Empty = the standard card. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loyalty_settings', fn (Blueprint $table) => $table->json('card_design')->nullable()->after('max_accounts_per_device'));
    }

    public function down(): void
    {
        Schema::table('loyalty_settings', fn (Blueprint $table) => $table->dropColumn('card_design'));
    }
};
