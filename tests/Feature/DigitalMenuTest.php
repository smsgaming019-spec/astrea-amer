<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Business;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\User;
use App\Services\PageService;
use App\Services\SubscriptionService;
use App\Support\OpeningHours;
use App\Support\Tenancy\TenantContext;
use App\Support\Widgets;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Master brief, Essential: digital menu, offer prices in the menu, opening hours, block order. */
class DigitalMenuTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $owner;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2027-01-06 13:00:00', 'UTC')); // Wednesday 15:00 in Beirut
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        [$this->business, $this->owner] = $this->site('essential');
    }

    /** @return array{0: Business, 1: User} a published website on a plan */
    private function site(string $plan): array
    {
        $b = Business::factory()->create(['timezone' => 'Asia/Beirut', 'currency' => 'USD', 'default_locale' => 'en']);
        $owner = User::factory()->owner($b)->create();
        $pages = app(PageService::class);
        $this->platform(fn () => $pages->publish($pages->ensure($b, $this->admin), $this->admin));
        $bundle = $this->platform(fn () => Bundle::where('key', $plan)->first());
        app(SubscriptionService::class)->create($b, $bundle, ['period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonths(3), 'grace_days' => 3], $this->admin);

        return [$b, $owner];
    }

    private function in(callable $cb, ?Business $b = null): mixed
    {
        return app(TenantContext::class)->forBusiness(($b ?? $this->business)->id, $cb);
    }

    private function product(array $over = []): MenuItem
    {
        $this->actingAs($this->owner)->post(route('dashboard.website.menu.category.store'), ['name_en' => 'Coffee', 'name_ar' => 'قهوة'])->assertSessionHasNoErrors();
        $category = $this->in(fn () => MenuCategory::latest('id')->first());
        $this->actingAs($this->owner)->post(route('dashboard.website.menu.item.store'), $over + ['menu_category_id' => $category->id, 'name_en' => 'Latte', 'name_ar' => 'لاتيه', 'price' => '4.50', 'is_available' => 1])->assertSessionHasNoErrors();

        return $this->in(fn () => MenuItem::latest('id')->first());
    }

    private function widgets(array $input): void
    {
        $this->actingAs($this->owner)->putJson(route('dashboard.website.widgets'), ['widgets' => $input])->assertOk();
    }

    public function test_owner_builds_the_menu_and_visitors_see_it_in_both_languages(): void
    {
        $item = $this->product(['image' => UploadedFile::fake()->image('latte.jpg', 400, 400)]);
        $this->assertNotNull($item->media_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'menu.item_created', 'business_id' => $this->business->id]);

        auth()->logout();
        $this->get(route('menu.show', $this->business->slug))->assertOk()->assertSee('Coffee')->assertSee('Latte')->assertSee('4.50 USD');
        $this->get(route('menu.show', ['slug' => $this->business->slug, 'lang' => 'ar']))->assertOk()->assertSee('dir="rtl"', false)->assertSee('لاتيه');
        $this->get(route('page.show', $this->business->slug))->assertOk()->assertSee('astrea-w-menu', false)->assertSee('Latte');

        $this->actingAs($this->owner)->post(route('dashboard.website.menu.item.toggle', $item->id));
        auth()->logout();
        $this->get(route('menu.show', $this->business->slug))->assertNotFound(); // its only product is sold out
    }

    public function test_menu_needs_the_plan_and_stays_inside_the_business(): void
    {
        $item = $this->product();
        [$other, $otherOwner] = $this->site('essential');
        $this->actingAs($otherOwner)->get(route('dashboard.website.menu.item.edit', $item->id))->assertNotFound();
        $this->actingAs($otherOwner)->post(route('dashboard.website.menu.item.update', $item->id), ['menu_category_id' => $item->menu_category_id, 'name_en' => 'Hacked'])->assertNotFound();
        $this->actingAs($otherOwner)->post(route('dashboard.website.menu.item.store'), ['menu_category_id' => $item->menu_category_id, 'name_en' => 'Stray'])->assertSessionHasErrors('menu_category_id');
        $this->assertSame('Latte', $this->in(fn () => $item->fresh()->name_en));

        $none = Business::factory()->create();
        $this->actingAs(User::factory()->owner($none)->create())->get(route('dashboard.website.menu.index'))->assertForbidden();
        $this->get(route('menu.show', $none->slug))->assertNotFound();
    }

    public function test_super_admin_edits_any_menu_and_a_full_section_cannot_be_deleted(): void
    {
        $item = $this->product();
        $this->actingAs($this->admin)->withSession(['auth.two_factor_confirmed' => true]);
        $this->get(route('admin.websites.menu.index', $this->business))->assertOk()->assertSee('Latte');
        $this->get(route('admin.websites.menu.item.edit', ['business' => $this->business, 'item' => $item->id]))->assertOk();
        $this->delete(route('admin.websites.menu.category.destroy', ['business' => $this->business, 'category' => $item->menu_category_id]))->assertSessionHasErrors('category');
        $this->delete(route('admin.websites.menu.item.destroy', ['business' => $this->business, 'item' => $item->id]))->assertSessionHasNoErrors();
        $this->delete(route('admin.websites.menu.category.destroy', ['business' => $this->business, 'category' => $item->menu_category_id]))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->in(fn () => MenuCategory::count()));
    }

    public function test_a_live_offer_lowers_the_menu_price_and_links_to_the_product(): void
    {
        [$this->business, $this->owner] = $this->site('growth');
        $item = $this->product();
        $this->actingAs($this->owner)->post(route('dashboard.marketing.offers.store'), ['name_en' => 'Latte deal', 'old_price' => '4.50', 'new_price' => '3', 'menu_item_id' => $item->id, 'ends_at' => '2027-01-06T18:00', 'is_active' => 1])->assertSessionHasNoErrors();
        $offer = $this->in(fn () => Offer::first());
        $this->assertSame(33, $offer->discountPercent());

        auth()->logout();
        $this->get(route('menu.show', $this->business->slug))->assertSee('3.00 USD')->assertSee('4.50 USD');
        $this->get(route('track.offer', $offer->id))->assertRedirect(route('menu.show', $this->business->slug).'#item-'.$item->id);

        $this->travelTo(Carbon::parse('2027-01-06 16:30:00', 'UTC')); // 18:30 in Beirut: the offer is over
        $this->get(route('menu.show', $this->business->slug))->assertDontSee('3.00 USD')->assertSee('4.50 USD');
    }

    public function test_happy_hour_discount_applies_to_a_menu_product(): void
    {
        [$this->business, $this->owner] = $this->site('growth');
        $item = $this->product(['price' => '10']);
        $this->actingAs($this->owner)->post(route('dashboard.marketing.events.store'), [
            'name_en' => 'Happy Hour', 'type' => 'happy_hour', 'starts_at' => '2027-01-06T14:00', 'ends_at' => '2027-01-06T17:00', 'is_active' => 1,
            'items' => [['kind' => 'discount', 'value' => '-20%', 'menu_item_id' => $item->id]],
        ])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get(route('menu.show', $this->business->slug))->assertSee('8.00 USD');
        $this->get(route('page.show', $this->business->slug))->assertSee('8.00 USD');
    }

    public function test_opening_hours_save_and_know_when_the_business_is_open(): void
    {
        $hours = [];
        foreach (OpeningHours::DAYS as $d) {
            $hours[$d] = ['open' => $d === 7 ? 0 : 1, 'from' => '09:00', 'to' => $d === 5 ? '01:00' : '18:00'];
        }
        $this->actingAs($this->owner)->put(route('dashboard.website.hours'), ['hours' => $hours])->assertSessionHasNoErrors();
        $b = $this->business->fresh();
        $at = fn (string $local) => OpeningHours::now($b, Carbon::parse($local, 'Asia/Beirut'))['open'];
        $this->assertTrue($at('2027-01-06 15:00'));
        $this->assertFalse($at('2027-01-06 18:00'));
        $this->assertTrue($at('2027-01-09 00:30'), 'Friday runs past midnight');
        $this->assertFalse($at('2027-01-10 12:00'), 'Sunday is closed');

        auth()->logout();
        $this->get(route('page.show', $this->business->slug))->assertSee('Open now, until 18:00');

        $staff = User::factory()->staff($this->business)->create();
        $this->actingAs($staff)->put(route('dashboard.website.hours'), ['hours' => []])->assertForbidden();
    }

    public function test_blocks_can_be_reordered_across_positions(): void
    {
        $this->widgets(['menu' => ['on' => 1]]);
        $this->widgets(['hours' => ['on' => 1]]);
        $this->widgets(['review' => ['on' => 1]]);
        $state = fn () => Widgets::state($this->in(fn () => \App\Models\Page::first()->draft()->first())->settings);
        $this->assertSame(['menu', 'review', 'hours'], array_values(array_intersect(Widgets::sequence($state()), ['menu', 'review', 'hours'])));

        $this->widgets(['hours' => ['move' => 'up']]);
        $this->widgets(['hours' => ['move' => 'up']]);
        $this->assertSame(['hours', 'menu', 'review'], array_values(array_intersect(Widgets::sequence($state()), ['menu', 'review', 'hours'])));
        $this->assertSame('middle', $state()['hours']['position']);
    }
}
