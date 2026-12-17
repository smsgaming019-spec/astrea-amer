<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // bundle_id null = a request to renew the base plan (page + dashboard), sent from the renewal-only page.
    public function up(): void
    {
        Schema::table('activation_requests', function (Blueprint $table) {
            $table->foreignId('bundle_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('activation_requests', function (Blueprint $table) {
            $table->foreignId('bundle_id')->nullable(false)->change();
        });
    }
};
