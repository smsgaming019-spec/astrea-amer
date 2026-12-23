<?php

use Database\Seeders\CatalogueSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master brief, Essential: the digital menu (categories and products) and weekly opening hours.
 * Offers and event lines can point at a menu product, so its price follows the offer while that is live.
 * Reversible. Existing businesses whose plan includes the menu get it switched on for them right away.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name_en', 80)->nullable();
            $table->string('name_ar', 80)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['business_id', 'sort']);
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_category_id')->constrained()->cascadeOnDelete();
            $table->string('name_en', 80)->nullable();
            $table->string('name_ar', 80)->nullable();
            $table->string('description_en', 300)->nullable();
            $table->string('description_ar', 300)->nullable();
            $table->decimal('price', 12, 2)->nullable(); // empty = no price shown
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_available')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['business_id', 'menu_category_id', 'sort']);
        });

        Schema::table('businesses', fn (Blueprint $table) => $table->json('opening_hours')->nullable()->after('maps_url'));
        Schema::table('offers', fn (Blueprint $table) => $table->foreignId('menu_item_id')->nullable()->after('link_url')->constrained()->nullOnDelete());
        Schema::table('event_offers', fn (Blueprint $table) => $table->foreignId('menu_item_id')->nullable()->after('offer_id')->constrained()->nullOnDelete());

        // Existing installs only (a fresh install gets the catalogue from the seeder).
        if (DB::table('features')->exists()) {
            // Only the new feature is added: names, prices and other features stay as the Super Admin left them.
            [$en, $ar] = CatalogueSeeder::FEATURES['menu'];
            $feature = \App\Models\Feature::firstOrCreate(['key' => 'menu'], ['name_en' => $en, 'name_ar' => $ar, 'is_core' => false, 'sort' => 2]);
            \App\Models\Bundle::whereNotNull('tier')->get()->each(fn ($plan) => $plan->features()->syncWithoutDetaching([$feature->id]));
            $entitlements = app(\App\Services\EntitlementService::class);
            \App\Models\Business::query()->each(fn ($b) => $entitlements->recompute($b));
        }
    }

    public function down(): void
    {
        Schema::table('event_offers', fn (Blueprint $table) => $table->dropConstrainedForeignId('menu_item_id'));
        Schema::table('offers', fn (Blueprint $table) => $table->dropConstrainedForeignId('menu_item_id'));
        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn('opening_hours'));
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');

        $id = DB::table('features')->where('key', 'menu')->value('id');
        if ($id) {
            DB::table('bundle_features')->where('feature_id', $id)->delete();
            DB::table('business_features')->where('feature_id', $id)->delete();
            DB::table('features')->where('id', $id)->delete();
        }
    }
};
