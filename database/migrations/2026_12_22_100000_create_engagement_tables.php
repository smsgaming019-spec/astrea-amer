<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6 — Bundle Three: Google review link, satisfaction survey, monthly draw (DATABASE.md §8).
 * The draw is completely separate from reviews: no table links an entry to a review or a survey.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engagement_settings', function (Blueprint $table) {
            $table->foreignId('business_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('google_review_url', 500)->nullable();
            $table->boolean('show_review_card')->default(true);
            $table->boolean('show_survey_card')->default(true);
            $table->boolean('show_draw_card')->default(true);
            $table->timestamps();
        });

        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('questions');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('survey_id')->constrained()->cascadeOnDelete();
            $table->json('answers'); // each answer keeps a copy of its question, so later edits never change old answers
            $table->unsignedTinyInteger('rating')->nullable(); // the first 1–5 rating question, for the summary
            $table->char('device_hash', 64);
            $table->date('local_date');
            $table->dateTime('submitted_at');
            $table->unique(['survey_id', 'device_hash', 'local_date']); // one answer per phone per day
            $table->index(['business_id', 'submitted_at']);
        });

        Schema::create('draws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->char('month', 7); // YYYY-MM in the business's timezone
            $table->string('prize_en', 120)->nullable();
            $table->string('prize_ar', 120)->nullable();
            $table->string('status', 12)->default('open'); // open|drawn|confirmed
            $table->unsignedBigInteger('winner_entry_id')->nullable();
            $table->unsignedInteger('entries_at_draw')->nullable();
            $table->foreignId('drawn_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('drawn_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'month']);
        });

        Schema::create('draw_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('phone', 24);
            $table->char('device_hash', 64);
            $table->dateTime('passed_over_at')->nullable(); // picked but not reachable; excluded from a new pick
            $table->dateTime('created_at');
            $table->unique(['draw_id', 'phone']); // one entry per phone per month
            $table->index(['draw_id', 'device_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('draw_entries');
        Schema::dropIfExists('draws');
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('surveys');
        Schema::dropIfExists('engagement_settings');
    }
};
