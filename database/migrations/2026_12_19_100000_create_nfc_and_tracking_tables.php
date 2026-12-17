<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 — NFC and QR center (DATABASE.md §5).
 * A card's chip holds DOMAIN/t/{uid}; the QR printed on the same card holds DOMAIN/q/{uid}.
 * Stand-alone QR codes (posters, table cards) live in qr_codes with their own code.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfc_cards', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 16)->unique();
            $table->foreignId('business_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('purpose', 20)->default('main_page');      // main_page | loyalty
            $table->string('chip_type', 20)->default('ntag215');      // ntag213 | ntag215 | ntag424
            $table->string('card_color', 10)->default('black');       // black | white
            $table->string('form', 10)->default('card');              // card | stand
            $table->string('status', 20)->default('unassigned');      // unassigned | active | inactive | lost
            $table->string('label', 80)->nullable();
            $table->string('destination_url', 500)->nullable();       // null = the business page
            $table->unsignedInteger('last_chip_counter')->nullable();
            $table->timestamp('assigned_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['business_id', 'status']);
        });

        Schema::create('qr_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->string('purpose', 20)->default('main_page');
            $table->string('label', 80)->nullable();
            $table->string('destination_url', 500)->nullable();
            $table->string('status', 20)->default('active');          // active | inactive
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['business_id', 'status']);
        });

        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->string('source', 10);                             // nfc | qr | direct
            $table->foreignId('nfc_card_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('qr_code_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('visited_at');
            $table->date('local_date');                                // in the business's timezone
            $table->char('ip_hash', 64);                               // salted per day: never the raw IP
            $table->char('device_hash', 64);
            $table->string('user_agent', 255)->nullable();
            $table->string('referrer', 255)->nullable();               // host only
            $table->unsignedInteger('chip_counter')->nullable();
            $table->index(['business_id', 'local_date', 'source']);
            $table->index(['nfc_card_id', 'visited_at']);
            $table->index(['qr_code_id', 'visited_at']);
        });

        Schema::create('link_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('page_link_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('page_visit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('link_type', 20);
            $table->string('link_url', 500);
            $table->timestamp('clicked_at');
            $table->date('local_date');
            $table->index(['business_id', 'local_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('link_clicks');
        Schema::dropIfExists('page_visits');
        Schema::dropIfExists('qr_codes');
        Schema::dropIfExists('nfc_cards');
    }
};
