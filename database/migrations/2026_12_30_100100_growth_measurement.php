<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master brief, Growth: monthly event schedules, campaign occasions, and how often each offer is shown
 * and opened. Reversible; existing events and campaigns keep working unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->string('repeat_month_days', 100)->nullable()->after('repeat_days')); // "1,15"
        Schema::table('campaigns', fn (Blueprint $table) => $table->string('kind', 20)->default('custom')->after('name'));

        Schema::table('offers', function (Blueprint $table) {
            $table->string('description_en', 200)->nullable()->after('name_ar');
            $table->string('description_ar', 200)->nullable()->after('description_en');
        });

        // One counter per offer per day. No visitor data is kept.
        Schema::create('offer_impressions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->date('local_date');
            $table->unsignedInteger('shown')->default(0);
            $table->unique(['offer_id', 'local_date']);
            $table->index(['business_id', 'local_date']);
        });
        Schema::table('link_clicks', fn (Blueprint $table) => $table->foreignId('offer_id')->nullable()->after('page_link_id')->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('link_clicks', fn (Blueprint $table) => $table->dropConstrainedForeignId('offer_id'));
        Schema::dropIfExists('offer_impressions');
        Schema::table('offers', fn (Blueprint $table) => $table->dropColumn(['description_en', 'description_ar']));
        Schema::table('campaigns', fn (Blueprint $table) => $table->dropColumn('kind'));
        // Monthly events cannot be expressed without the column: pause them instead of letting them run every day.
        DB::table('events')->whereNotNull('repeat_month_days')->update(['status' => 'paused']);
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn('repeat_month_days'));
    }
};
