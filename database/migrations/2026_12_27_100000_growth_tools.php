<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Growth tools (unified brief part 3):
 * - events: weekly repeat (Happy Hour on chosen days between two times, in the business's timezone);
 * - offers: a link to the related menu item, and published_at so a never-published offer reads "Draft";
 * - polls + poll_votes: customer polls, one vote per phone per poll, results private to the business.
 * Reversible. Existing offers count as already published (they were live before this change).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('repeat_days', 13)->nullable()->after('ends_at'); // ISO weekdays "1,3,5" (1 = Monday)
            $table->time('daily_start')->nullable()->after('repeat_days');
            $table->time('daily_end')->nullable()->after('daily_start');
        });

        Schema::table('offers', function (Blueprint $table) {
            $table->string('link_url', 500)->nullable()->after('new_price');
            $table->dateTime('published_at')->nullable()->after('is_active');
        });
        DB::table('offers')->whereNull('published_at')->update(['published_at' => DB::raw('created_at')]);

        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('question_en', 160)->nullable();
            $table->string('question_ar', 160)->nullable();
            $table->json('options'); // [{en, ar}, …] 2–6 options; the index is the stored vote
            $table->string('status', 10)->default('draft'); // draft|open|closed
            $table->dateTime('opened_at')->nullable();
            $table->dateTime('closes_at')->nullable(); // optional automatic close
            $table->dateTime('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['business_id', 'status']);
        });

        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('option');
            $table->char('device_hash', 64);
            $table->date('local_date');
            $table->dateTime('voted_at');
            $table->unique(['poll_id', 'device_hash']); // one vote per phone per poll
            $table->index(['business_id', 'voted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('polls');
        Schema::table('offers', fn (Blueprint $table) => $table->dropColumn(['link_url', 'published_at']));
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['repeat_days', 'daily_start', 'daily_end']));
    }
};
