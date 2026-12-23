<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\NfcCard;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\PageVisit;
use App\Models\Permission;
use App\Models\QrCode;
use App\Models\User;
use App\Services\EntitlementService;
use App\Services\PageService;
use App\Services\SubscriptionService;
use App\Services\Website\WidgetInjector;
use App\Support\Widgets;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Phase 2: one website editor (admin + owner), HTML/ZIP designs, blocks, links, automatic NFC link + QR. */
class WebsiteEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
    }

    /** Creates a website through "+ Add New Website", as the Super Admin does. */
    private function createWebsite(array $over = []): Business
    {
        $this->actingAs($this->admin)->post(route('admin.websites.store'), array_merge([
            'name_en' => 'Shine and Go', 'slug' => 'shine-and-go', 'timezone' => 'Asia/Beirut', 'default_locale' => 'en',
            'currency' => 'USD', 'whatsapp' => '+961 70 123 456', 'maps_url' => 'https://maps.example.com/shine',
            'description_en' => 'Car wash, polish and detailing.', 'owner_name' => 'Sam Owner', 'owner_email' => 'sam@example.test', 'owner_password' => 'Aa1'.\Illuminate\Support\Str::random(12),
        ], $over))->assertSessionHasNoErrors()->assertRedirect();

        return $this->platform(fn () => Business::where('slug', $over['slug'] ?? 'shine-and-go')->firstOrFail());
    }

    private function owner(Business $b): User
    {
        return $this->platform(fn () => User::where('business_id', $b->id)->where('role', 'owner')->firstOrFail());
    }

    private function plan(Business $b, string $key): void
    {
        $bundle = $this->platform(fn () => Bundle::where('key', $key)->firstOrFail());
        app(SubscriptionService::class)->create($b, $bundle, ['period' => 'monthly', 'amount' => 10, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $this->admin);
    }

    private function draft(Business $b): PageVersion
    {
        return $this->platform(fn () => PageVersion::with('links')->find(Page::where('business_id', $b->id)->value('draft_version_id')));
    }

    private function zip(array $files): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'z').'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $body);
        }
        $zip->close();

        return new UploadedFile($path, 'site.zip', 'application/zip', null, true);
    }

    public function test_add_new_website_creates_business_owner_draft_nfc_link_and_qr(): void
    {
        $b = $this->createWebsite();

        $this->assertSame('USD', $b->currency);
        $this->assertSame('+961 70 123 456', $b->whatsapp);
        $this->assertSame('sam@example.test', $this->owner($b)->email);

        $draft = $this->draft($b);
        $this->assertSame(Widgets::allOff(), $draft->settings['widgets'], 'new optional features start off');
        $this->assertNull($this->platform(fn () => Page::where('business_id', $b->id)->value('published_version_id')), 'nothing is public yet');

        $card = $this->platform(fn () => NfcCard::where('business_id', $b->id)->where('is_website_link', true)->first());
        $qr = $this->platform(fn () => QrCode::where('business_id', $b->id)->first());
        $this->assertNotNull($card);
        $this->assertNotNull($qr);
        $this->get(route('page.show', $b->slug))->assertNotFound();
    }

    public function test_slug_must_be_unique_and_not_reserved(): void
    {
        $this->createWebsite();
        $this->actingAs($this->admin)->post(route('admin.websites.store'), ['name_en' => 'X', 'slug' => 'shine-and-go', 'timezone' => 'UTC', 'default_locale' => 'en', 'currency' => 'USD'])->assertSessionHasErrors('slug');
        $this->actingAs($this->admin)->post(route('admin.websites.store'), ['name_en' => 'X', 'slug' => 'admin', 'timezone' => 'UTC', 'default_locale' => 'en', 'currency' => 'USD'])->assertSessionHasErrors('slug');
    }

    public function test_generate_uses_real_details_and_publish_keeps_nfc_and_qr_urls(): void
    {
        $b = $this->createWebsite();
        $owner = $this->owner($b);
        $card = $this->platform(fn () => NfcCard::where('business_id', $b->id)->where('is_website_link', true)->first());
        $qr = $this->platform(fn () => QrCode::where('business_id', $b->id)->first());
        $nfcUrl = $card->tapUrl();
        $qrUrl = $qr->url();

        $this->actingAs($owner)->postJson(route('dashboard.website.generate'), ['theme' => 'astrea-base'])->assertOk()->assertJson(['ok' => true]);
        $draft = $this->draft($b);
        $this->assertSame('builder', $draft->mode);
        $this->assertSame('Car wash, polish and detailing.', $draft->settings['intro_en']);
        $this->assertEqualsCanonicalizing(['whatsapp', 'maps'], $draft->links->pluck('type')->all());
        $this->assertStringContainsString('wa.me/96170123456', $draft->links->firstWhere('type', 'whatsapp')->url);

        $this->actingAs($owner)->post(route('dashboard.website.publish'))->assertRedirect();
        $this->get(route('page.show', $b->slug))->assertOk()->assertSee('Shine and Go');

        $this->assertSame($nfcUrl, $card->fresh()->tapUrl());
        $this->assertSame($qrUrl, $qr->fresh()->url());
        $this->get($nfcUrl)->assertRedirect();
        $this->get($qrUrl)->assertRedirect();
    }

    public function test_live_site_is_unchanged_until_publish(): void
    {
        $b = $this->createWebsite();
        $owner = $this->owner($b);
        $this->actingAs($owner)->postJson(route('dashboard.website.generate'), ['theme' => 'astrea-base'])->assertOk();
        $this->actingAs($owner)->post(route('dashboard.website.publish'));

        $this->actingAs($owner)->putJson(route('dashboard.website.look'), [
            'headline_en' => 'Brand new headline', 'colors' => ['background' => '#ffffff', 'text' => '#111111', 'accent' => '#8a6a32'],
        ])->assertOk();

        $this->get(route('page.show', $b->slug))->assertDontSee('Brand new headline');
        $this->actingAs($owner)->get(route('dashboard.website.preview'))->assertOk()->assertSee('Brand new headline');
        $this->actingAs($owner)->post(route('dashboard.website.publish'));
        $this->get(route('page.show', $b->slug))->assertSee('Brand new headline');
    }

    public function test_unreadable_colours_are_refused(): void
    {
        $b = $this->createWebsite();
        $this->actingAs($this->owner($b))->putJson(route('dashboard.website.look'), [
            'headline_en' => 'Hi', 'colors' => ['background' => '#ffffff', 'text' => '#eeeeee', 'accent' => '#000000'],
        ])->assertStatus(422)->assertJsonValidationErrors('colors.text');
    }

    public function test_html_upload_is_admin_only_and_reports_missing_files(): void
    {
        $b = $this->createWebsite();
        $html = '<!doctype html><html><head><link rel="stylesheet" href="css/site.css"></head><body><header>Top</header><img src="img/a.png"><a data-astrea-link="menu" href="#">Menu</a></body></html>';

        $this->actingAs($this->owner($b))->post(route('dashboard.website.upload'), ['kind' => 'html', 'file' => UploadedFile::fake()->createWithContent('index.html', $html)])->assertForbidden();

        $this->actingAs($this->admin)->post(route('admin.websites.upload', $b), ['kind' => 'html', 'file' => UploadedFile::fake()->createWithContent('index.html', $html)])->assertSessionHasNoErrors();
        $draft = $this->draft($b);
        $this->assertSame('custom_html', $draft->mode);
        $this->assertEqualsCanonicalizing(['css/site.css', 'img/a.png'], $draft->import_report['missing']);
        $this->assertSame(['menu'], $draft->import_report['links']);
        $this->assertTrue(AuditLog::where('action', 'website.design_uploaded')->exists());
    }

    public function test_zip_upload_serves_assets_skips_server_code_and_reports(): void
    {
        $b = $this->createWebsite();
        $zip = $this->zip([
            'site/index.html' => '<!doctype html><html><head><link rel="stylesheet" href="css/a.css"></head><body><section>Hero</section><div data-astrea-slot="offers"></div><img src="img/missing.png"></body></html>',
            'site/css/a.css' => 'body{color:#111}',
            'site/api.php' => '<?php echo 1;',
            'site/__MACOSX/._x' => 'junk',
        ]);
        $this->actingAs($this->admin)->post(route('admin.websites.upload', $b), ['kind' => 'zip', 'file' => $zip])->assertSessionHasNoErrors();

        $draft = $this->draft($b);
        $report = $draft->import_report;
        $this->assertSame(['img/missing.png'], $report['missing']);
        $this->assertSame(['offers'], $report['slots']);
        $this->assertSame('server_code', collect($report['skipped'])->firstWhere('file', 'api.php')['reason']);
        $this->assertNotNull($draft->asset_root);

        // Draft assets: signed link works, a changed signature does not.
        $url = \App\Http\Controllers\SiteFileController::draftUrl($draft);
        $this->get($url)->assertOk()->assertHeader('Content-Security-Policy');
        $css = str_replace('/index.html', '/css/a.css', $url);
        $this->get($css)->assertOk()->assertSee('color:#111', false);
        $this->get(preg_replace('#/d/(\d+)/(\d+)/([a-f0-9]+)/#', '/d/$1/$2/'.str_repeat('0', 32).'/', $css))->assertForbidden();
        $this->get(str_replace('/index.html', '/api.php', $url))->assertNotFound();

        // Published assets exist only after publishing.
        $this->actingAs($this->admin)->post(route('admin.websites.publish', $b));
        $live = $this->platform(fn () => PageVersion::find(Page::where('business_id', $b->id)->value('published_version_id')));
        $this->get(\App\Http\Controllers\SiteFileController::publishedUrl($b, $live))->assertOk();
    }

    public function test_zip_with_path_traversal_is_refused(): void
    {
        $b = $this->createWebsite();
        $zip = $this->zip(['index.html' => '<html><body>x</body></html>', '../evil.html' => 'x']);
        $this->actingAs($this->admin)->post(route('admin.websites.upload', $b), ['kind' => 'zip', 'file' => $zip])->assertSessionHasErrors('file');
        $this->assertSame('builder', $this->draft($b)->mode);
    }

    public function test_injector_uses_slot_then_fallback_binds_links_and_never_duplicates(): void
    {
        $b = $this->createWebsite();
        $this->plan($b, 'growth');
        $owner = $this->owner($b);
        $this->actingAs($owner)->putJson(route('dashboard.website.links'), [
            'links' => [['type' => 'menu', 'url' => 'https://example.com/menu.pdf', 'is_visible' => 1]],
            'bindings' => ['order' => 'menu'],
        ])->assertOk();
        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['offers' => ['on' => 1, 'position' => 'middle']]])->assertOk();
        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['event' => ['on' => 1, 'position' => 'top']]])->assertOk();

        $draft = $this->draft($b);
        $html = '<html><head></head><body><header>H</header><div data-astrea-slot="offers"></div><a data-astrea-link="order" href="#">Order</a><a data-astrea-link="menu" href="#">Menu</a></body></html>';
        $out = $this->platform(fn () => app(WidgetInjector::class)->inject($html, $b, $draft, true));

        $this->assertSame(1, substr_count($out['html'], 'data-astrea-widget="offers"'));
        $this->assertMatchesRegularExpression('#data-astrea-slot="offers"><div class="astrea-w astrea-w--offers#', $out['html']);
        $this->assertMatchesRegularExpression('#</header>\s*<div class="astrea-w astrea-w--event#', $out['html'], 'no slot: falls back below the top section');
        $this->assertSame(2, substr_count($out['html'], 'https://example.com/menu.pdf'), 'both bound buttons open the menu link');
        $this->assertSame(1, substr_count($out['html'], '<link rel="stylesheet" href="'), 'assets are added once');
    }

    public function test_locked_feature_cannot_be_switched_on_and_upgrade_unlocks_it(): void
    {
        $b = $this->createWebsite();
        $owner = $this->owner($b);
        $this->plan($b, 'essential');

        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['offers' => ['on' => 1, 'position' => 'middle']]])
            ->assertStatus(422)->assertJsonValidationErrors('widgets.offers');
        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['review' => ['on' => 1, 'position' => 'bottom']]])->assertOk();

        $this->plan($b, 'growth');
        app(EntitlementService::class)->recompute($b);
        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['offers' => ['on' => 1, 'position' => 'middle']]])->assertOk()->assertJson(['focus' => 'astrea-w-offers']);
        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['draw' => ['on' => 1, 'position' => 'bottom']]])->assertStatus(422);

        // Turning off keeps the chosen position.
        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['offers' => ['on' => 0, 'position' => 'top']]])->assertOk();
        $saved = $this->draft($b)->settings['widgets']['offers'];
        $this->assertSame([false, 'top'], [$saved['on'], $saved['position']]);
    }

    public function test_first_offer_from_the_editor_and_editor_only_placeholder(): void
    {
        $b = $this->createWebsite();
        $this->plan($b, 'growth');
        $owner = $this->owner($b);
        $this->actingAs($owner)->putJson(route('dashboard.website.widgets'), ['widgets' => ['offers' => ['on' => 1, 'position' => 'middle']]])->assertOk();
        $this->actingAs($owner)->post(route('dashboard.website.publish'));

        $this->actingAs($owner)->get(route('dashboard.website.preview'))->assertSee(__('website.empty.offers'));
        $this->get(route('page.show', $b->slug))->assertDontSee(__('website.empty.offers'))->assertDontSee('astrea-w--offers', false);

        $this->actingAs($owner)->postJson(route('dashboard.website.offer'), ['name_en' => 'Full wash', 'old_price' => 20, 'new_price' => 15])->assertOk();
        $this->get(route('page.show', $b->slug))->assertSee('Full wash');
    }

    public function test_test_destination_is_not_counted_but_real_visits_are(): void
    {
        $b = $this->createWebsite();
        $owner = $this->owner($b);
        $this->actingAs($owner)->postJson(route('dashboard.website.generate'), ['theme' => 'astrea-base']);
        $this->actingAs($owner)->post(route('dashboard.website.publish'));

        $dest = $this->actingAs($owner)->get(route('dashboard.website.test', 'nfc'))->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('src=test', $dest);
        $this->get($dest)->assertOk();
        $this->assertSame(0, $this->platform(fn () => PageVisit::where('business_id', $b->id)->count()));

        $card = $this->platform(fn () => NfcCard::where('business_id', $b->id)->where('is_website_link', true)->first());
        $this->get($card->tapUrl());
        $this->assertSame(1, $this->platform(fn () => PageVisit::where('business_id', $b->id)->where('source', 'nfc')->count()));

        $this->actingAs($owner)->get(route('dashboard.website.qr', 'png'))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($owner)->get(route('dashboard.website.qr', 'svg'))->assertOk();
    }

    public function test_tenant_isolation_and_staff_permissions(): void
    {
        $a = $this->createWebsite();
        $other = $this->createWebsite(['slug' => 'other-biz', 'name_en' => 'Other Biz', 'owner_email' => 'o@example.test']);
        $ownerA = $this->owner($a);

        // An owner only ever edits their own website; the admin URL is closed to them.
        $this->actingAs($ownerA)->get(route('admin.websites.edit', $other))->assertForbidden();
        $this->actingAs($ownerA)->putJson(route('dashboard.website.info'), ['name_en' => 'Renamed', 'default_locale' => 'en'])->assertOk();
        $this->assertSame('Renamed', $a->fresh()->name_en);
        $this->assertSame('Other Biz', $other->fresh()->name_en);

        // The owner cannot change the slug (Super Admin only).
        $this->actingAs($ownerA)->putJson(route('dashboard.website.info'), ['name_en' => 'Renamed', 'default_locale' => 'en', 'slug' => 'stolen'])->assertOk();
        $this->assertSame('shine-and-go', $a->fresh()->slug);

        // Staff without page.edit get nothing; with it they edit design but not business information.
        $staff = User::factory()->staff($a)->create();
        $this->actingAs($staff)->get(route('dashboard.website.edit'))->assertForbidden();
        $staff->permissions()->attach($this->platform(fn () => Permission::where('key', 'page.edit')->value('id')));
        $this->actingAs($staff->fresh())->get(route('dashboard.website.edit'))->assertOk();
        $this->actingAs($staff->fresh())->putJson(route('dashboard.website.info'), ['name_en' => 'Staff', 'default_locale' => 'en'])->assertForbidden();
    }

    public function test_admin_editor_opening_is_audited_and_pages_render_in_both_languages(): void
    {
        $b = $this->createWebsite();
        foreach (['en', 'ar'] as $locale) {
            $this->admin->forceFill(['locale' => $locale])->save();
            $this->actingAs($this->admin)->get(route('admin.websites.index'))->assertOk()->assertSee('Shine and Go');
            $this->actingAs($this->admin)->get(route('admin.websites.create'))->assertOk();
            $this->actingAs($this->admin)->get(route('admin.websites.edit', $b))->assertOk()->assertSee(__('website.links_card.title', [], $locale));
        }
        $this->assertTrue(AuditLog::where('action', 'website.editor_opened')->exists());
        $this->actingAs($this->owner($b))->get(route('dashboard.website.edit'))->assertOk()->assertSee(__('website.step.features'));
        $this->actingAs($this->owner($b))->get(route('dashboard.page.edit'))->assertOk();
    }
}
