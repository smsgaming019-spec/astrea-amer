<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Step 1 notes (owner 2026-12-23): no time zone field (always Lebanon), USD or LBP only, area suggestions,
 * one short description, and the Super Admin sets the owner's password (no setup link).
 */
class WebsiteStepOneTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
    }

    private function create(array $over = [])
    {
        return $this->actingAs($this->admin)->post(route('admin.websites.store'), array_merge([
            'name_en' => 'Cedar Salon', 'slug' => 'cedar-salon', 'default_locale' => 'ar', 'currency' => 'LBP',
            'address' => 'Jounieh', 'description_en' => 'Hair and nails.',
        ], $over));
    }

    private function business(): Business
    {
        return $this->platform(fn () => Business::where('slug', 'cedar-salon')->firstOrFail());
    }

    public function test_time_zone_is_always_lebanon_and_cannot_be_sent(): void
    {
        $this->create(['timezone' => 'UTC'])->assertSessionHasNoErrors();
        $this->assertSame('Asia/Beirut', $this->business()->timezone);

        // Editing Step 1 never changes it either.
        $b = $this->business();
        $this->actingAs($this->admin)->put(route('admin.websites.info', $b), [
            'name_en' => 'Cedar Salon', 'slug' => 'cedar-salon', 'default_locale' => 'ar', 'timezone' => 'Europe/Paris',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Asia/Beirut', $b->fresh()->timezone);
    }

    public function test_only_usd_or_lbp(): void
    {
        $this->create(['currency' => 'EUR'])->assertSessionHasErrors('currency');
        $this->create(['currency' => 'usd'])->assertSessionHasErrors('currency');
        $this->create(['currency' => 'LBP'])->assertSessionHasNoErrors();
        $this->assertSame('LBP', $this->business()->currency);
    }

    public function test_one_short_description_and_area_suggestions(): void
    {
        $this->create(['description_ar' => 'نص قديم'])->assertSessionHasNoErrors();
        $b = $this->business();
        $this->assertSame('Hair and nails.', $b->description_en);
        $this->assertNull($b->description_ar);
        $this->assertSame('Jounieh', $b->address);

        $html = $this->actingAs($this->admin)->get(route('admin.websites.create'))->assertOk()->getContent();
        $this->assertStringContainsString('list="lb-areas"', $html);
        $this->assertStringContainsString('<datalist id="lb-areas">', $html);
        $this->assertStringNotContainsString('name="timezone"', $html);
        $this->assertStringNotContainsString('name="description_ar"', $html);
        $this->assertStringContainsString('name="owner_password"', $html);
    }

    public function test_admin_sets_the_owner_password_and_no_setup_link_is_made(): void
    {
        $password = 'Aa1'.Str::random(14);
        $this->create(['owner_name' => 'Rana', 'owner_email' => 'rana@example.test', 'owner_password' => $password])
            ->assertSessionHasNoErrors()->assertSessionMissing('setup_url');

        $owner = $this->platform(fn () => User::where('email', 'rana@example.test')->firstOrFail());
        $this->assertTrue(Hash::check($password, $owner->password));
        $this->assertFalse((bool) $owner->must_set_password);

        // The password is never written anywhere readable.
        $logs = $this->platform(fn () => AuditLog::all()->map(fn ($l) => json_encode($l->toArray()))->join(' '));
        $this->assertStringNotContainsString($password, $logs);
    }

    public function test_owner_email_needs_a_strong_password(): void
    {
        $this->create(['owner_name' => 'Rana', 'owner_email' => 'rana@example.test'])->assertSessionHasErrors('owner_password');
        $this->create(['owner_name' => 'Rana', 'owner_email' => 'rana@example.test', 'owner_password' => 'short1'])->assertSessionHasErrors('owner_password');
        $this->create(['owner_name' => 'Rana', 'owner_email' => 'rana@example.test', 'owner_password' => 'alllowercase123'])->assertSessionHasErrors('owner_password');
    }
}
