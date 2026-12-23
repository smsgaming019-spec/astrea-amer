<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Owner decision 2026-12-23: a verified NTAG 424 tap gives the point right after the PIN, without the cashier. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tap_tokens', fn (Blueprint $table) => $table->boolean('signed_tap')->default(false)->after('source'));
    }

    public function down(): void
    {
        Schema::table('tap_tokens', fn (Blueprint $table) => $table->dropColumn('signed_tap'));
    }
};
