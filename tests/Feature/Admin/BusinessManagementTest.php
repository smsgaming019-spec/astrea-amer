<?php

namespace Tests\Feature\Admin;

use App\Enums\BusinessStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessFeature;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessManagementTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $over = []): array
    {
        return array_merge([
            'name_en' => 'Shine and Go', 'name_ar' => 'شاين أند غو', 'slug' => 'Shine-And-Go',
            'category' => 'Car care', 'timezone' => 'Asia/Beirut', 'default_locale' => 'en', 'currency' => 'usd',
            'contact_phone' => '+961 70 000 000', 'contact_email' => 'hello@example.com', 'address' => 'Beirut',
        ], $over);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->signInAdmin();
    }

    public function test_creates_business_with_every_optional_feature_locked(): void
    {
        $response = $this->post('/admin/businesses', $this->valid());

        $business = Business::firstOrFail();
        $response->assertRedirect("/admin/businesses/{$business->id}")->assertSessionHas('success');
        $this->assertSame('shine-and-go', $business->slug);
        $this->assertSame('USD', $business->currency);

        $rows = $this->platform(fn () => BusinessFeature::where('business_id', $business->id)->get());
        $this->assertSame(13, $rows->count());
        $this->assertTrue($rows->every(fn ($r) => $r->status === 'locked'));
        $this->assertTrue(AuditLog::where('action', 'business.created')->exists());
    }

    public function test_rejects_reserved_duplicate_and_malformed_addresses(): void
    {
        Business::factory()->create(['slug' => 'taken']);

        $this->post('/admin/businesses', $this->valid(['slug' => 'admin']))->assertSessionHasErrors(['slug' => __('admin.slug_reserved')]);
        $this->post('/admin/businesses', $this->valid(['slug' => 'pricing']))->assertSessionHasErrors('slug');
        $this->post('/admin/businesses', $this->valid(['slug' => 'taken']))->assertSessionHasErrors('slug');
        $this->post('/admin/businesses', $this->valid(['slug' => 'has space']))->assertSessionHasErrors('slug');
        $this->post('/admin/businesses', $this->valid(['slug' => '-bad-']))->assertSessionHasErrors('slug');
        $this->post('/admin/businesses', $this->valid(['slug' => 'ab']))->assertSessionHasErrors('slug');
        $this->assertSame(1, Business::count());
    }

    public function test_list_shows_one_card_per_business_with_its_links(): void
    {
        $a = Business::factory()->create(['name_en' => 'Card One']);
        $b = Business::factory()->create(['name_en' => 'Card Two']);

        $html = $this->get('/admin/businesses')->assertOk()
            ->assertSee('Card One')->assertSee('Card Two')->assertSee(__('admin.no_plan'))
            ->assertSee(route('admin.websites.edit', $a), false)->assertSee(route('admin.businesses.show', $b), false)
            ->getContent();

        $this->assertSame(2, substr_count($html, '<li class="biz-card">'));
    }

    public function test_validates_required_fields_timezone_and_currency(): void
    {
        $this->post('/admin/businesses', $this->valid(['name_en' => '', 'timezone' => 'Mars/Base', 'currency' => 'DOLLARS', 'contact_email' => 'nope']))
            ->assertSessionHasErrors(['name_en', 'timezone', 'currency', 'contact_email']);
    }

    public function test_updates_business_and_logs_before_and_after(): void
    {
        $business = Business::factory()->create(['name_en' => 'Old']);

        $this->put("/admin/businesses/{$business->id}", $this->valid(['name_en' => 'New', 'slug' => $business->slug]))
            ->assertRedirect("/admin/businesses/{$business->id}");

        $this->assertSame('New', $business->fresh()->name_en);
        $log = AuditLog::where('action', 'business.updated')->firstOrFail();
        $this->assertSame('Old', $log->before['name_en']);
        $this->assertSame('New', $log->after['name_en']);
    }

    public function test_suspend_requires_reason_blocks_accounts_and_reactivate_restores(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->owner($business)->create();

        $this->post("/admin/businesses/{$business->id}/suspend", [])->assertSessionHasErrors('reason');
        $this->assertSame(BusinessStatus::Active, $business->fresh()->status);

        $this->post("/admin/businesses/{$business->id}/suspend", ['reason' => 'Unpaid'])->assertSessionHas('success');
        $this->assertSame(BusinessStatus::Suspended, $business->fresh()->status);
        $this->assertFalse($owner->fresh()->canAccess());
        $this->assertSame('Unpaid', AuditLog::where('action', 'business.status_changed')->latest('id')->first()->after['reason']);

        $this->post("/admin/businesses/{$business->id}/reactivate")->assertSessionHas('success');
        $this->assertTrue($owner->fresh()->canAccess());
    }

    public function test_archive_keeps_all_data(): void
    {
        $business = Business::factory()->create();
        User::factory()->owner($business)->create();

        $this->post("/admin/businesses/{$business->id}/archive", ['reason' => 'Closed'])->assertSessionHas('success');

        $this->assertSame(BusinessStatus::Archived, $business->fresh()->status);
        $this->assertNotNull(Business::find($business->id));
        $this->assertSame(1, $business->users()->count());
    }

    public function test_list_filters_by_search_and_status(): void
    {
        Business::factory()->create(['name_en' => 'Alpha Café']);
        Business::factory()->suspended()->create(['name_en' => 'Beta Salon']);

        $this->get('/admin/businesses?q=alpha')->assertSee('Alpha Café')->assertDontSee('Beta Salon');
        $this->get('/admin/businesses?status=suspended')->assertSee('Beta Salon')->assertDontSee('Alpha Café');
        $this->get('/admin/businesses?q=zzz')->assertSee(__('admin.no_results'));
    }

    public function test_unknown_business_returns_404(): void
    {
        $this->get('/admin/businesses/999')->assertNotFound();
    }
}
