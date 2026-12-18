<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Three separate facts about a bundle request (owner decision 2026-12-19):
 * 1. the owner reports a payment (amount, currency, reference) — a claim, nothing more;
 * 2. the Super Admin verifies that payment (who, when) — still unlocks nothing;
 * 3. approving the request creates the subscription — only this enables the bundle.
 * No online payment: money moves outside ASTREA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activation_requests', function (Blueprint $table) {
            $table->decimal('payment_amount', 12, 2)->nullable()->after('message');
            $table->char('payment_currency', 3)->nullable()->after('payment_amount');
            $table->string('payment_reference', 120)->nullable()->after('payment_currency');
            $table->timestamp('payment_verified_at')->nullable()->after('payment_reference');
            $table->foreignId('payment_verified_by')->nullable()->after('payment_verified_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('activation_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_verified_by');
            $table->dropColumn(['payment_amount', 'payment_currency', 'payment_reference', 'payment_verified_at']);
        });
    }
};
