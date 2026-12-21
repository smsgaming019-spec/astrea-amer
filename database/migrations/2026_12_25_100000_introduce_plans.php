<?php

use Database\Seeders\CatalogueSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plans (owner decision 2026-12-20): Essential ⊂ Growth ⊂ Premium replace the separate bundles.
 * Plans are bundles with a tier. The old bundles stay (inactive) so history keeps its names.
 * Existing open subscriptions keep their access but are flagged for the Super Admin to review;
 * nothing is moved automatically.
 */
return new class extends Migration
{
    private const LEGACY = ['loyalty', 'marketing', 'engagement'];

    public function up(): void
    {
        Schema::table('bundles', function (Blueprint $table) {
            $table->unsignedTinyInteger('tier')->nullable()->after('key');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->timestamp('review_flagged_at')->nullable()->after('status');
            $table->string('review_note', 255)->nullable()->after('review_flagged_at');
        });

        Schema::table('activation_requests', function (Blueprint $table) {
            $table->foreignId('current_bundle_id')->nullable()->after('bundle_id')->constrained('bundles')->nullOnDelete();
            $table->string('period', 20)->nullable()->after('current_bundle_id');
            $table->decimal('quoted_amount', 12, 2)->nullable()->after('period');
            $table->char('quoted_currency', 3)->nullable()->after('quoted_amount');
            $table->string('receipt_path')->nullable()->after('payment_reference');
        });

        // Existing installs only (a fresh install gets the catalog from the seeder).
        if (DB::table('features')->exists()) {
            (new CatalogueSeeder)->run();
            DB::table('bundles')->whereIn('key', self::LEGACY)->update(['is_active' => false, 'tier' => null, 'updated_at' => now()]);

            $legacyIds = DB::table('bundles')->whereIn('key', self::LEGACY)->pluck('id');
            DB::table('subscriptions')
                ->whereIn('status', ['scheduled', 'active', 'grace'])
                ->where(fn ($q) => $q->whereNull('bundle_id')->orWhereIn('bundle_id', $legacyIds))
                ->update(['review_flagged_at' => now(), 'review_note' => 'legacy_bundle', 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (DB::table('bundles')->whereIn('key', self::LEGACY)->exists()) {
            DB::table('bundles')->whereIn('key', self::LEGACY)->update(['is_active' => true]);
        }
        // Plans that were never used go away; used ones stay (history must keep its names).
        $planIds = DB::table('bundles')->whereIn('key', ['essential', 'growth', 'premium'])->pluck('id');
        foreach ($planIds as $id) {
            $used = DB::table('subscriptions')->where('bundle_id', $id)->exists() || DB::table('activation_requests')->where('bundle_id', $id)->exists();
            if (! $used) {
                DB::table('prices')->where('bundle_id', $id)->delete();
                DB::table('bundle_features')->where('bundle_id', $id)->delete();
                DB::table('bundles')->where('id', $id)->delete();
            }
        }

        Schema::table('activation_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_bundle_id');
            $table->dropColumn(['period', 'quoted_amount', 'quoted_currency', 'receipt_path']);
        });
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn(['review_flagged_at', 'review_note']));
        Schema::table('bundles', fn (Blueprint $table) => $table->dropColumn('tier'));
    }
};
