<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\User;
use App\Services\Website\WidgetInjector;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Owner model 2026-12-23: links are cards (icon, name, short line, arrow) and always reach the page. */
class LinkCardsTest extends TestCase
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

    private function website(): Business
    {
        $this->actingAs($this->admin)->post(route('admin.websites.store'), [
            'name_en' => 'Lina Beauty', 'slug' => 'lina-beauty', 'timezone' => 'Asia/Beirut', 'default_locale' => 'en',
            'currency' => 'USD', 'owner_name' => 'Lina', 'owner_email' => 'lina@example.test', 'owner_password' => 'Aa1'.\Illuminate\Support\Str::random(12),
        ])->assertSessionHasNoErrors();

        return $this->platform(fn () => Business::where('slug', 'lina-beauty')->firstOrFail());
    }

    private function draft(Business $b): PageVersion
    {
        return $this->platform(fn () => PageVersion::with('links')->find(Page::where('business_id', $b->id)->value('draft_version_id')));
    }

    private function saveLinks(Business $b, array $links): void
    {
        $this->actingAs($this->admin)->put(route('admin.websites.links', $b), ['links' => $links])->assertSessionHasNoErrors();
    }

    public function test_short_line_is_saved_and_has_a_default_per_type(): void
    {
        $b = $this->website();
        $this->saveLinks($b, [
            ['type' => 'instagram', 'url' => 'https://instagram.com/lina', 'note_en' => 'Our nails and hair', 'note_ar' => 'أظافر وشعر', 'is_visible' => 1],
            ['type' => 'whatsapp', 'url' => 'https://wa.me/96170040817', 'is_visible' => 1],
            ['type' => 'tiktok', 'url' => 'https://tiktok.com/@lina', 'is_visible' => 1],
        ]);

        [$insta, $wa, $tiktok] = $this->draft($b)->links->sortBy('sort')->values()->all();
        $this->assertSame('Our nails and hair', $insta->note());
        app()->setLocale('ar');
        $this->assertSame('أظافر وشعر', $insta->note());
        app()->setLocale('en');
        $this->assertSame('+961 70 040 817 · Chat with us', $wa->note(), 'a Lebanese WhatsApp number is shown, grouped');
        $this->assertSame(__('page.link_note.tiktok'), $tiktok->note());
    }

    public function test_short_line_is_limited_in_length(): void
    {
        $b = $this->website();
        $this->actingAs($this->admin)->put(route('admin.websites.links', $b), ['links' => [
            ['type' => 'instagram', 'url' => 'https://instagram.com/lina', 'note_en' => str_repeat('a', 81), 'is_visible' => 1],
        ]])->assertSessionHasErrors('links.0.note_en');
    }

    public function test_generated_page_shows_links_as_cards_before_feature_blocks(): void
    {
        $b = $this->website();
        $this->saveLinks($b, [['type' => 'facebook', 'url' => 'https://facebook.com/lina', 'is_visible' => 1]]);

        $html = $this->actingAs($this->admin)->get(route('admin.websites.preview', $b))->assertOk()->getContent();
        $this->assertStringContainsString('links-card', $html, 'the base theme uses the card style');
        $this->assertStringContainsString('class="link-ico"', $html);
        $this->assertStringContainsString('class="link-note" dir="auto">'.e(__('page.link_note.facebook')).'</span>', $html);
    }

    public function test_uploaded_design_gets_the_links_it_has_no_button_for_once(): void
    {
        $b = $this->website();
        $this->saveLinks($b, [
            ['type' => 'instagram', 'url' => 'https://instagram.com/lina', 'is_visible' => 1],
            ['type' => 'facebook', 'url' => 'https://facebook.com/lina', 'is_visible' => 1],
            ['type' => 'maps', 'url' => 'https://maps.example.com/lina', 'is_visible' => 0],
        ]);
        $draft = $this->draft($b);
        $inject = fn (string $html) => $this->platform(fn () => app(WidgetInjector::class)->inject($html, $b, $draft, true));

        $out = $inject('<html><head></head><body><header>H</header><a data-astrea-link="instagram" href="#">IG</a></body></html>');
        $this->assertSame(1, substr_count($out['html'], 'data-astrea-widget="links"'));
        $this->assertMatchesRegularExpression('#</header>\s*<div class="astrea-w astrea-w--links#', $out['html'], 'placed right after the header');
        $this->assertSame(1, substr_count($out['html'], 'https://instagram.com/lina'), 'the design button keeps Instagram; no second card');
        $this->assertStringContainsString('https://facebook.com/lina', $out['html']);
        $this->assertStringNotContainsString('maps.example.com', $out['html'], 'hidden links stay hidden');
        $this->assertSame('top', $out['placed']['links']);

        $slot = $inject('<html><head></head><body><header>H</header><section data-astrea-slot="links"></section></body></html>');
        $this->assertMatchesRegularExpression('#data-astrea-slot="links"><div class="astrea-w astrea-w--links#', $slot['html']);
        $this->assertSame('slot', $slot['placed']['links']);

        $all = $inject('<html><head></head><body><a data-astrea-link="instagram">IG</a><a data-astrea-link="facebook">FB</a></body></html>');
        $this->assertStringNotContainsString('astrea-w--links', $all['html'], 'every link has its own button: no block');
    }
    public function test_main_link_is_shown_first_and_again_after_publishing(): void
    {
        $b = $this->website();
        $nfc = $this->platform(fn () => \App\Models\NfcCard::where('business_id', $b->id)->firstOrFail()->tapUrl());

        $this->actingAs($this->admin)->get(route('admin.websites.edit', $b))->assertOk()
            ->assertSeeInOrder([__('website.main_link.title'), $nfc, __('website.step.info')], false)
            ->assertDontSee(__('website.main_link.published'));

        $this->actingAs($this->admin)->post(route('admin.websites.publish', $b))->assertRedirect();
        $this->actingAs($this->admin)->get(route('admin.websites.edit', $b))->assertOk()
            ->assertSee(__('website.main_link.published'))->assertSee($nfc, false);

        $other = $this->platform(fn () => \App\Models\NfcCard::where('business_id', '!=', $b->id)->pluck('id'));
        $this->assertNotContains($nfc, $this->platform(fn () => \App\Models\NfcCard::whereIn('id', $other)->get()->map->tapUrl()->all()), 'each business has its own main link');
    }

    private function pngDataUri(): string
    {
        $im = imagecreatetruecolor(40, 40);
        imagefill($im, 0, 0, imagecolorallocate($im, 200, 80, 120));
        ob_start();
        imagepng($im);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }

    public function test_upload_fills_empty_links_contact_details_and_logo_from_the_file(): void
    {
        $b = $this->website();
        $this->saveLinks($b, [['type' => 'instagram', 'url' => 'https://instagram.com/already-set', 'is_visible' => 1]]);
        $html = '<!doctype html><html><head><meta name="description" content="Hair &amp; nails in Aley."></head><body>'
            .'<img class="logo" alt="Lina" src="'.$this->pngDataUri().'">'
            .'<a href="https://www.instagram.com/from-file/">IG</a><a href="https://facebook.com/lina.file">FB</a>'
            .'<a href="https://wa.me/96170040817">WA</a><a href="https://maps.app.goo.gl/abc">Map</a>'
            .'<a href="https://www.google.com/search?q=lina">not a map</a><a href="https://example.com/x">other</a>'
            .'<a href="tel:+961 70 040 817">Call</a><a href="mailto:Hello@Lina.test?subject=hi">Mail</a></body></html>';

        $this->actingAs($this->admin)->post(route('admin.websites.upload', $b), ['kind' => 'html', 'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('index.html', $html)])->assertSessionHasNoErrors();

        $draft = $this->draft($b);
        $links = $draft->links->sortBy('sort')->pluck('url', 'type')->all();
        $this->assertSame('https://instagram.com/already-set', $links['instagram'], 'an existing link is never replaced');
        $this->assertSame('https://facebook.com/lina.file', $links['facebook']);
        $this->assertSame('https://wa.me/96170040817', $links['whatsapp']);
        $this->assertSame('https://maps.app.goo.gl/abc', $links['maps']);
        $this->assertCount(4, $links, 'a Google search and an unknown site are not added');

        $fresh = $this->platform(fn () => Business::find($b->id));
        $this->assertSame('+961 70 040 817', $fresh->contact_phone);
        $this->assertSame('hello@lina.test', $fresh->contact_email);
        $this->assertSame('+96170040817', $fresh->whatsapp);
        $this->assertSame('Hair & nails in Aley.', $fresh->description_en);
        $this->assertNotEmpty($draft->settings['logo'] ?? null, 'the inline logo became the website logo');
        $this->assertEqualsCanonicalizing(['facebook', 'whatsapp', 'maps', 'phone', 'email', 'whatsapp_number', 'map_link', 'description', 'logo'], $draft->import_report['autofill']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'website.autofilled', 'business_id' => $b->id]);

        // Uploading again fills nothing new and changes nothing the owner already has.
        $this->actingAs($this->admin)->post(route('admin.websites.upload', $b), ['kind' => 'html', 'file' => \Illuminate\Http\UploadedFile::fake()->createWithContent('index.html', $html)])->assertSessionHasNoErrors();
        $this->assertSame([], $this->draft($b)->import_report['autofill']);
        $this->assertCount(4, $this->draft($b)->links);
    }

    public function test_design_buttons_pointing_at_saved_links_are_tracked_and_not_repeated(): void
    {
        $b = $this->website();
        $this->saveLinks($b, [
            ['type' => 'instagram', 'url' => 'https://instagram.com/lina', 'is_visible' => 1],
            ['type' => 'tiktok', 'url' => 'https://tiktok.com/@lina', 'is_visible' => 1],
        ]);
        $draft = $this->draft($b);
        $ig = $draft->links->firstWhere('type', 'instagram');
        $html = '<html><head></head><body><header>H</header><a class="ig" href="https://www.instagram.com/lina/">IG</a></body></html>';

        $live = $this->platform(fn () => app(WidgetInjector::class)->inject($html, $b, $draft, false));
        $this->assertStringContainsString('<a class="ig" href="'.e(route('track.link', $ig->id)).'"', $live['html'], 'the design button is counted');
        $this->assertStringNotContainsString('instagram.com/lina', $live['html']);
        $this->assertSame(1, substr_count($live['html'], 'class="link-label"'), 'only TikTok is added as a card');
    }

    public function test_admin_qr_downloads_and_test_destinations_work_and_qr_is_shown_by_the_main_link(): void
    {
        $b = $this->website();
        $this->actingAs($this->admin)->get(route('admin.websites.qr', ['business' => $b, 'format' => 'png']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->actingAs($this->admin)->get(route('admin.websites.qr', ['business' => $b, 'format' => 'svg']))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.websites.qr', ['business' => $b, 'format' => 'gif']))->assertNotFound();
        $this->actingAs($this->admin)->get(route('admin.websites.test', ['business' => $b, 'kind' => 'nfc']))->assertRedirect();
        $this->actingAs($this->admin)->get(route('admin.websites.test', ['business' => $b, 'kind' => 'qr']))->assertRedirect();

        $this->actingAs($this->admin)->get(route('admin.websites.edit', $b))->assertOk()
            ->assertSeeInOrder([__('website.main_link.title'), __('website.main_link.qr_title'), __('website.main_link.print'), __('website.step.info')], false);
    }
}
