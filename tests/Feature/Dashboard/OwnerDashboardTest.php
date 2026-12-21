<?php

namespace Tests\Feature\Dashboard;

use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\Permission;
use App\Models\User;
use App\Notifications\ActivationDecided;
use App\Services\ActivationService;
use App\Services\SubscriptionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Phase 3: owner dashboard — access per role, plan bar, onboarding, profile, bundles, staff, notifications. */
class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->business = Business::factory()->create(['contact_phone' => null, 'contact_email' => null]);
        $this->owner = User::factory()->owner($this->business)->create();
    }

    private function staffWith(array $keys): User
    {
        $staff = User::factory()->staff($this->business)->create();
        $staff->permissions()->sync(Permission::whereIn('key', $keys)->pluck('id'));

        return $staff;
    }

    public function test_every_owner_screen_renders_in_both_languages(): void
    {
        foreach (['en', 'ar'] as $locale) {
            $this->owner->forceFill(['locale' => $locale])->save();
            $this->actingAs($this->owner->fresh());
            foreach (['dashboard.home', 'dashboard.notifications.index', 'dashboard.plans.index', 'dashboard.billing', 'dashboard.profile.edit', 'dashboard.staff.index', 'dashboard.staff.create', 'dashboard.page.edit', 'dashboard.page.preview'] as $route) {
                $this->get(route($route))->assertOk();
            }
        }
        $this->get(route('dashboard.home'))->assertSee('dir="rtl"', false);
    }

    public function test_onboarding_checklist_tracks_progress(): void
    {
        $this->actingAs($this->owner)->get(route('dashboard.home'))
            ->assertOk()->assertSee(__('owner.step.contact'))->assertSee(__('owner.setup_progress', ['done' => 1, 'total' => 5]));

        $this->business->forceFill(['contact_phone' => '+961 1 234567'])->save();
        $this->get(route('dashboard.home'))->assertSee(__('owner.setup_progress', ['done' => 2, 'total' => 5]));
    }

    public function test_staff_see_only_what_they_are_allowed(): void
    {
        $staff = $this->staffWith([]);
        $this->actingAs($staff);
        $this->get(route('dashboard.home'))->assertOk()->assertDontSee(__('owner.setup_title'));
        $this->get(route('dashboard.page.edit'))->assertForbidden();
        $this->get(route('dashboard.billing'))->assertForbidden();
        $this->get(route('dashboard.profile.edit'))->assertForbidden();
        $this->get(route('dashboard.staff.index'))->assertForbidden();
        $this->post(route('dashboard.plans.request', Bundle::first()), ['period' => 'monthly'])->assertForbidden();

        $editor = $this->staffWith(['page.edit']);
        $this->actingAs($editor)->get(route('dashboard.page.edit'))->assertOk();
        $this->get(route('dashboard.billing'))->assertForbidden();
    }

    public function test_super_admin_and_guests_cannot_use_the_owner_dashboard(): void
    {
        $this->get(route('dashboard.home'))->assertRedirect(route('login'));
        $this->signInAdmin();
        $this->get(route('dashboard.page.edit'))->assertForbidden();
    }

    public function test_profile_update_cannot_change_slug_timezone_or_currency(): void
    {
        $slug = $this->business->slug;
        $this->actingAs($this->owner)->put(route('dashboard.profile.update'), [
            'name_en' => 'New name', 'name_ar' => 'اسم', 'category' => 'Salon', 'default_locale' => 'ar',
            'contact_phone' => '+1 555', 'contact_email' => 'hi@example.com', 'address' => 'Main St',
            'slug' => 'hijack', 'timezone' => 'UTC', 'currency' => 'EUR',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $b = $this->business->fresh();
        $this->assertSame('New name', $b->name_en);
        $this->assertSame($slug, $b->slug);
        $this->assertSame($this->business->currency, $b->currency);
        $this->assertSame($this->business->timezone, $b->timezone);
    }

    public function test_plan_bar_shows_stages_and_hides_for_staff_without_billing(): void
    {
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();
        app(SubscriptionService::class)->create($this->business, null, [
            'amount' => 30, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDay(), 'expires_at' => now()->addDays(2), 'grace_days' => 3,
        ], $admin);
        app(SubscriptionService::class)->sweep();

        $this->actingAs($this->owner)->get(route('dashboard.home'))->assertSee(__('owner.plan_bar'))->assertSee(__('owner.base_plan'));

        $this->actingAs($this->staffWith(['page.edit']))->get(route('dashboard.home'))->assertDontSee(__('owner.plan_bar'));
        $this->actingAs($this->staffWith(['billing.view']))->get(route('dashboard.home'))->assertSee(__('owner.plan_bar'));
    }

    public function test_owner_requests_a_locked_bundle_once_and_hears_the_decision(): void
    {
        $bundle = Bundle::first();
        $this->actingAs($this->owner)->get(route('dashboard.plans.index'))->assertSee($bundle->name_en)->assertSee(__('owner.request_activation'));

        $this->post(route('dashboard.plans.request', $bundle), ['period' => 'monthly', 'message' => 'Please'])->assertRedirect();
        $this->post(route('dashboard.plans.request', $bundle), ['period' => 'monthly'])->assertSessionHasErrors('bundle_id');
        $this->assertSame(1, $this->platform(fn () => ActivationRequest::where('business_id', $this->business->id)->count()));
        $this->get(route('dashboard.plans.index'))->assertDontSee(route('dashboard.plans.request', $bundle))->assertSee(__('owner.pending_approval'));

        $admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $request = $this->platform(fn () => ActivationRequest::first());
        app(ActivationService::class)->reject($request, $admin, 'Not yet');

        $this->assertSame(1, $this->owner->notifications()->where('type', ActivationDecided::class)->count());
        $this->get(route('dashboard.notifications.index'))->assertSee(__('owner.n_decided.rejected', ['bundle' => $bundle->label]))->assertSee('Not yet');
    }

    public function test_notifications_can_be_marked_read_only_by_their_owner(): void
    {
        $other = User::factory()->owner(Business::factory()->create())->create();
        $other->notify(new ActivationDecided(new ActivationRequest(['status' => 'approved', 'business_id' => $other->business_id])));
        $id = $other->notifications()->first()->id;

        $this->actingAs($this->owner)->post(route('dashboard.notifications.read', $id))->assertNotFound();
        $this->assertNull($other->notifications()->first()->read_at);
    }

    public function test_owner_manages_staff_of_own_business_only(): void
    {
        $this->actingAs($this->owner)->post(route('dashboard.staff.store'), [
            'name' => 'Sam', 'email' => 'sam@example.com', 'locale' => 'en',
            'permissions' => Permission::whereIn('key', ['page.edit'])->pluck('id')->all(),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sam = User::where('email', 'sam@example.com')->first();
        $this->assertSame($this->business->id, $sam->business_id);
        $this->assertTrue($sam->hasBusinessPermission('page.edit'));
        $this->assertFalse($sam->hasBusinessPermission('billing.view'));

        $foreign = User::factory()->staff(Business::factory()->create())->create();
        $this->assertContains($this->get(route('dashboard.staff.edit', $foreign))->status(), [403, 404]);
        $this->assertContains($this->post(route('dashboard.staff.suspend', $foreign), ['reason' => 'test'])->status(), [403, 404]);
        $this->assertSame('active', $foreign->fresh()->status->value);
        $this->get(route('dashboard.staff.edit', $this->owner))->assertForbidden();
    }
}
