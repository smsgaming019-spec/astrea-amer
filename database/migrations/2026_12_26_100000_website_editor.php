<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Website editor (brief part 2). Additive and reversible:
 * - businesses: WhatsApp number, map link and a short description (Step 1, Business information).
 * - page_versions: asset_root (folder of an uploaded ZIP design) and import_report (what the upload check found).
 * - nfc_cards: is_website_link marks the permanent NFC link made automatically for every website.
 * Nothing existing is changed or removed; existing pages keep showing exactly what they show today.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('whatsapp', 32)->nullable()->after('contact_phone');
            $table->string('maps_url', 500)->nullable()->after('address');
            $table->text('description_en')->nullable()->after('maps_url');
            $table->text('description_ar')->nullable()->after('description_en');
        });

        Schema::table('page_versions', function (Blueprint $table) {
            $table->string('asset_root', 191)->nullable()->after('custom_html_path');
            $table->json('import_report')->nullable()->after('asset_root');
        });

        Schema::table('nfc_cards', function (Blueprint $table) {
            $table->boolean('is_website_link')->default(false)->after('purpose');
        });
    }

    public function down(): void
    {
        Schema::table('nfc_cards', fn (Blueprint $table) => $table->dropColumn('is_website_link'));
        Schema::table('page_versions', fn (Blueprint $table) => $table->dropColumn(['asset_root', 'import_report']));
        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn(['whatsapp', 'maps_url', 'description_en', 'description_ar']));
    }
};
