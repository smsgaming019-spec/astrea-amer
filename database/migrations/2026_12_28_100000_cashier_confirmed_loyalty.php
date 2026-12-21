<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Unified brief part 4: a loyalty point is given only after a cashier confirms a purchase.
 * A verified tap + PIN creates a pending claim; the cashier confirms or rejects it. Existing points are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loyalty_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('loyalty_customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('tap_token_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->char('code', 4); // shown on the customer's phone so the cashier picks the right person
            $table->string('status', 10)->default('pending'); // pending|confirmed|rejected|expired
            $table->json('signals')->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->unsignedInteger('accuracy_m')->nullable();
            $table->dateTime('requested_at');
            $table->dateTime('expires_at');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status', 'expires_at']);
            $table->index(['loyalty_customer_id', 'status']);
        });

        Schema::table('loyalty_visits', function (Blueprint $table) {
            $table->foreignId('loyalty_claim_id')->nullable()->after('tap_token_id')->unique()->constrained()->nullOnDelete();
            $table->foreignId('confirmed_by')->nullable()->after('loyalty_claim_id')->constrained('users')->nullOnDelete();
        });

        DB::table('permissions')->where('key', 'redemptions.redeem')->update(['label_en' => 'Cashier: confirm purchases and hand over prizes', 'label_ar' => 'الكاشير: تأكيد المشتريات وتسليم الجوائز']);
    }

    public function down(): void
    {
        DB::table('permissions')->where('key', 'redemptions.redeem')->update(['label_en' => 'Redeem prize codes', 'label_ar' => 'استرداد رموز الجوائز']);
        Schema::table('loyalty_visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropConstrainedForeignId('loyalty_claim_id');
        });
        Schema::dropIfExists('loyalty_claims');
    }
};
