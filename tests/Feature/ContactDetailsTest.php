<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Owner request 2026-12-24: the Super Admin changes the public email and phone from the dashboard. */
class ContactDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        config(['astrea.contact_email' => 'old@example.test', 'astrea.contact_phone' => null]);
    }

    public function test_the_super_admin_changes_them_and_the_website_follows(): void
    {
        $this->actingAs(User::factory()->superAdmin()->withTwoFactor()->create());
        $this->get(route('admin.contact.edit'))->assertOk()->assertSee('old@example.test');
        $this->put(route('admin.contact.update'), ['email' => 'new@example.test', 'phone' => '+961 70 123 456'])->assertRedirect(route('admin.contact.edit'))->assertSessionHasNoErrors();
        $this->get('/contact')->assertSee('mailto:new@example.test', false)->assertSee('tel:+96170123456', false)->assertDontSee('old@example.test');
        $this->assertSame(1, $this->platform(fn () => AuditLog::where('action', 'contact.updated')->count()));

        // Emptied on purpose: hidden, and the environment value does not come back.
        $this->put(route('admin.contact.update'), ['email' => '', 'phone' => '+961 70 123 456'])->assertSessionHasNoErrors();
        $this->get('/contact')->assertDontSee('mailto:', false)->assertSee('tel:+96170123456', false);
    }

    public function test_wrong_values_are_refused_and_owners_cannot_open_it(): void
    {
        $this->actingAs(User::factory()->superAdmin()->withTwoFactor()->create());
        $this->put(route('admin.contact.update'), ['email' => 'nope', 'phone' => 'call me'])->assertSessionHasErrors(['email', 'phone']);
        $this->get('/contact')->assertSee('old@example.test');

        $this->actingAs(User::factory()->owner(Business::factory()->create())->create());
        $this->get(route('admin.contact.edit'))->assertStatus(403);
        $this->put(route('admin.contact.update'), ['email' => 'x@example.test'])->assertStatus(403);
    }
}
