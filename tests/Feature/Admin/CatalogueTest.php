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

    public function test_seeded_catalogue_has_three_plans_each_including_the_one_before(): void
    {
        $this->assertSame(['essential', 'growth', 'premium'], Bundle::orderBy('tier')->pluck('key')->all());
        $keys = fn (string $plan) => Bundle::where('key', $plan)->first()->features()->pluck('key')->sort()->values()->all();
        $this->assertSame(['google_review', 'menu', 'themes'], $keys('essential'));
        $this->assertEmpty(array_diff($keys('essential'), $keys('growth')));
        $this->assertEmpty(array_diff($keys('growth'), $keys('premium')));
        $this->assertContains('loyalty_card', $keys('premium'));
        $this->assertNotContains('loyalty_card', $keys('growth'));
        $this->assertTrue(Feature::where('key', 'public_page')->first()->is_core);
        // Plan sheet prices: monthly 10/15/25 USD, 12 months = 12 × monthly, no discount.
        foreach (['essential' => 10, 'growth' => 15, 'premium' => 25] as $plan => $monthly) {
            $id = Bundle::where('key', $plan)->value('id');
            $this->assertSame($monthly * 1.0, (float) Price::where('bundle_id', $id)->where('period', 'monthly')->value('amount'));
            $this->assertSame($monthly * 12.0, (float) Price::where('bundle_id', $id)->where('period', 'yearly')->value('amount'));
        }
    }

    public function test_updates_bundle_text_contents_and_active_flag(): void
    {
        $bundle = Bundle::where('key', 'premium')->first();
        $survey = Feature::where('key', 'survey')->first();
        $draw = Feature::where('key', 'monthly_draw')->first();
        $core = Feature::where('key', 'public_page')->first();

        $this->put("/admin/bundles/{$bundle->id}", [
            'name_en' => 'Reviews', 'name_ar' => 'التقييمات', 'description_en' => 'Short text', 'description_ar' => 'نص',
            'is_active' => '0', 'features' => [$survey->id, $draw->id, $core->id],
        ])->assertRedirect('/admin/bundles');

        $bundle->refresh();
        $this->assertSame('Reviews', $bundle->name_en);
        // A plan's contents and availability are the fixed catalog: only the text changed.
        $this->assertTrue($bundle->is_active);
        $this->assertContains('loyalty_card', $bundle->features()->pluck('key')->all());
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
        $this->post('/admin/prices', ['bundle_id' => '', 'period' => 'yearly', 'amount' => '100', 'currency' => 'USD'])->assertSessionHasErrors('bundle_id');
        $this->post('/admin/prices', ['period' => 'weekly', 'amount' => '-1', 'currency' => 'US'])->assertSessionHasErrors(['period', 'amount', 'currency']);

        // The new monthly price replaced the seeded one; the old one stays in history.
        $price = Price::where('bundle_id', $bundle->id)->where('period', 'monthly')->whereNull('active_to')->firstOrFail();
        $this->assertSame('USD', $price->currency);
        $this->assertSame(15.5, (float) $price->amount);
        $this->assertSame(2, Price::where('bundle_id', $bundle->id)->where('period', 'monthly')->count());

        $this->post("/admin/prices/{$price->id}/end")->assertSessionHas('success');
        $this->assertNotNull($price->fresh()->active_to);
        $this->post("/admin/prices/{$price->id}/end")->assertSessionHas('error');
        $this->assertSame(7, Price::count());
    }
}
