<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\BusinessFeature;
use App\Models\Feature;
use App\Models\Price;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->signInAdmin();
    }

    public function test_seeded_catalogue_has_three_bundles_with_real_features(): void
    {
        $this->assertSame(['loyalty', 'marketing', 'engagement'], Bundle::orderBy('sort')->pluck('key')->all());
        $this->assertSame(['loyalty_card', 'spin_wheel', 'scratch_win'], Bundle::where('key', 'loyalty')->first()->features()->orderBy('sort')->pluck('key')->all());
        $this->assertTrue(Feature::where('key', 'public_page')->first()->is_core);
        $this->assertSame(0, Price::count());
    }

    public function test_updates_bundle_text_contents_and_active_flag(): void
    {
        $bundle = Bundle::where('key', 'engagement')->first();
        $survey = Feature::where('key', 'survey')->first();
        $draw = Feature::where('key', 'monthly_draw')->first();
        $core = Feature::where('key', 'public_page')->first();

        $this->put("/admin/bundles/{$bundle->id}", [
            'name_en' => 'Reviews', 'name_ar' => 'التقييمات', 'description_en' => 'Short text', 'description_ar' => 'نص',
            'is_active' => '0', 'features' => [$survey->id, $draw->id, $core->id],
        ])->assertRedirect('/admin/bundles');

        $bundle->refresh();
        $this->assertSame('Reviews', $bundle->name_en);
        $this->assertFalse($bundle->is_active);
        // Core features can never be placed in a bundle.
        $this->assertEqualsCanonicalizing([$survey->id, $draw->id], $bundle->features()->pluck('features.id')->all());
        $this->assertTrue(AuditLog::where('action', 'bundle.updated')->exists());
    }

    public function test_bundle_requires_both_names(): void
    {
        $bundle = Bundle::first();
        $this->put("/admin/bundles/{$bundle->id}", ['name_en' => '', 'name_ar' => ''])->assertSessionHasErrors(['name_en', 'name_ar']);
    }

    public function test_new_features_are_locked_for_existing_businesses(): void
    {
        $business = Business::factory()->create();
        app(\App\Services\EntitlementService::class)->syncLockedFeatures($business);
        $new = Feature::create(['key' => 'extra', 'name_en' => 'Extra', 'name_ar' => 'إضافي', 'is_core' => false]);
        $bundle = Bundle::first();

        $this->put("/admin/bundles/{$bundle->id}", ['name_en' => $bundle->name_en, 'name_ar' => $bundle->name_ar, 'is_active' => '1', 'features' => [$new->id]]);

        $row = $this->platform(fn () => BusinessFeature::where('business_id', $business->id)->where('feature_id', $new->id)->first());
        $this->assertSame('locked', $row->status);
    }

    public function test_updates_feature_text(): void
    {
        $feature = Feature::where('key', 'spin_wheel')->first();

        $this->put("/admin/features/{$feature->id}", ['name_en' => 'Wheel', 'name_ar' => 'العجلة', 'description_en' => 'Spin to win'])
            ->assertRedirect('/admin/bundles');
        $this->assertSame('Wheel', $feature->fresh()->name_en);
    }

    public function test_adds_and_ends_prices_keeping_history(): void
    {
        $bundle = Bundle::first();

        $this->post('/admin/prices', ['bundle_id' => $bundle->id, 'period' => 'monthly', 'amount' => '15.5', 'currency' => 'usd'])->assertSessionHas('success');
        $this->post('/admin/prices', ['bundle_id' => '', 'period' => 'yearly', 'amount' => '100', 'currency' => 'USD'])->assertSessionHas('success');
        $this->post('/admin/prices', ['period' => 'weekly', 'amount' => '-1', 'currency' => 'US'])->assertSessionHasErrors(['period', 'amount', 'currency']);

        $price = Price::where('bundle_id', $bundle->id)->firstOrFail();
        $this->assertSame('USD', $price->currency);
        $this->assertNull(Price::whereNull('bundle_id')->first()->active_to);

        $this->post("/admin/prices/{$price->id}/end")->assertSessionHas('success');
        $this->assertNotNull($price->fresh()->active_to);
        $this->post("/admin/prices/{$price->id}/end")->assertSessionHas('error');
        $this->assertSame(2, Price::count());
    }
}
