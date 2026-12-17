<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 6 — Bundle Two: offers, events, campaigns (DATABASE.md §7). Coupons are NOT created (not approved).
 * Times are stored in UTC; owners enter them in the business's timezone.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name_en', 80)->nullable();
            $table->string('name_ar', 80)->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->decimal('old_price', 10, 2)->nullable();
            $table->decimal('new_price', 10, 2)->nullable();
            $table->char('currency', 3);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['business_id', 'is_active', 'sort']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name_en', 80)->nullable();
            $table->string('name_ar', 80)->nullable();
            $table->string('type', 20); // happy_hour|black_friday|holiday|anniversary|custom
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('banner_en', 160)->nullable();
            $table->string('banner_ar', 160)->nullable();
            $table->string('status', 12)->default('active'); // active|paused
            $table->timestamps();
            $table->index(['business_id', 'status', 'starts_at']);
        });

        Schema::create('event_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16); // discount|free_item|special_price
            $table->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('value', 40)->nullable();
            $table->string('description_en', 120)->nullable();
            $table->string('description_ar', 120)->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->foreignId('theme_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 12)->default('draft'); // draft|active|paused|cancelled (scheduled/live/completed are computed)
            $table->foreignId('activated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('activated_at')->nullable();
            $table->dateTime('paused_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status', 'starts_at']);
        });

        Schema::create('campaign_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 8); // offer|event
            $table->unsignedBigInteger('item_id');
            $table->timestamps();
            $table->unique(['campaign_id', 'item_type', 'item_id']);
            $table->index(['business_id', 'item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_items');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('event_offers');
        Schema::dropIfExists('events');
        Schema::dropIfExists('offers');
    }
};
