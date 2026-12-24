<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Owner request 2026-12-24: every business has a business card with its own NFC link, QR code and uploaded HTML/ZIP screen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', fn (Blueprint $table) => $table->json('business_card')->nullable()->after('opening_hours'));
        // The one business card link made for each business; other cards may also have the purpose "business_card".
        Schema::table('nfc_cards', fn (Blueprint $table) => $table->boolean('is_business_card_link')->default(false)->after('is_website_link'));
    }

    public function down(): void
    {
        Schema::table('nfc_cards', fn (Blueprint $table) => $table->dropColumn('is_business_card_link'));
        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn('business_card'));
    }
};
