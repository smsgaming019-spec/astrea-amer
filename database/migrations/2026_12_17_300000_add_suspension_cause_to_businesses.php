<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            // Why a business is suspended: `manual` (Super Admin) or `base_plan_expired` (automatic).
            // Only automatic suspensions are lifted automatically when the base plan is renewed.
            $table->string('suspension_cause', 30)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn('suspension_cause'));
    }
};
