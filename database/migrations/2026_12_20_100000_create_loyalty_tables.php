<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bundle One — Loyalty (DATABASE.md §6). Every table carries business_id (tenant isolation).
 * One point per customer per business per day is enforced by a unique key, not only by code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_settings', function (Blueprint $table) {
            $table->foreignId('business_id')->primary()->constrained()->restrictOnDelete();
            $table->string('strictness', 10)->default('normal'); // relaxed|normal|strict
            $table->unsignedSmallInteger('token_ttl_seconds')->default(60); // 30–60
            $table->boolean('location_check')->default(false);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_m')->default(150);
            $table->unsignedSmallInteger('pin_lock_minutes')->default(10);
            $table->unsignedTinyInteger('max_accounts_per_device')->default(2);
            $table->timestamps();
        });

        Schema::create('loyalty_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('phone', 20); // E.164
            $table->string('pin_hash');
            $table->boolean('pin_is_temporary')->default(false);
            $table->unsignedTinyInteger('failed_pin_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->string('status', 10)->default('active'); // active|blocked
            $table->dateTime('registered_at');
            $table->timestamp('last_visit_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'phone']);
            $table->index(['business_id', 'registered_at']);
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->char('device_hash', 64);
            $table->dateTime('first_seen_at');
            $table->dateTime('last_seen_at');
            $table->unique(['business_id', 'device_hash']);
        });

        Schema::create('loyalty_customer_devices', function (Blueprint $table) {
            $table->foreignId('loyalty_customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->dateTime('first_seen_at');
            $table->primary(['loyalty_customer_id', 'device_id']);
        });

        Schema::create('tap_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('nfc_card_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('qr_code_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 5); // nfc|qr
            $table->char('token_hash', 64)->unique();
            $table->char('session_hash', 64)->nullable();
            $table->unsignedInteger('chip_counter')->nullable();
            $table->json('signals')->nullable();
            $table->dateTime('issued_at');
            $table->dateTime('expires_at');
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->index(['business_id', 'issued_at']);
        });

        Schema::create('prizes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->string('name_en', 80)->nullable();
            $table->string('name_ar', 80)->nullable();
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedSmallInteger('probability_bp'); // basis points; active prizes total 10000
            $table->unsignedInteger('stock_total')->nullable(); // null = unlimited
            $table->unsignedInteger('stock_remaining')->nullable();
            $table->boolean('is_no_prize')->default(false); // A3: optional "thank you" entry, no code issued
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('loyalty_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('tap_token_id')->nullable()->constrained()->nullOnDelete();
            $table->date('local_date');
            $table->dateTime('visited_at');
            $table->unsignedInteger('cycle_no');
            $table->unsignedTinyInteger('visit_no'); // 1–7
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('accuracy_m')->nullable();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->json('signals')->nullable();
            $table->unique(['business_id', 'loyalty_customer_id', 'local_date']);
            $table->index(['business_id', 'local_date']);
        });

        Schema::create('loyalty_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_customer_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('cycle_no');
            $table->dateTime('earned_at');
            $table->string('game', 10)->nullable(); // wheel|scratch
            $table->foreignId('prize_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('status', 16)->default('awaiting_choice'); // awaiting_choice|awarded|redeemed|void
            $table->timestamps();
            $table->unique(['loyalty_customer_id', 'cycle_no']);
            $table->index(['business_id', 'status']);
        });

        Schema::create('redemption_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_reward_id')->unique()->constrained()->restrictOnDelete();
            $table->string('code', 16)->unique();
            $table->string('status', 10)->default('issued'); // issued|redeemed|void
            $table->timestamp('redeemed_at')->nullable();
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fraud_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->json('details')->nullable();
            $table->string('status', 10)->default('open'); // open|dismissed|confirmed
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        foreach (['fraud_flags', 'redemption_codes', 'loyalty_rewards', 'loyalty_visits', 'prizes', 'tap_tokens', 'loyalty_customer_devices', 'devices', 'loyalty_customers', 'loyalty_settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
