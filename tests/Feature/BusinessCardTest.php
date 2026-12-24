<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\NfcCard;
use App\Models\PageLink;
use App\Models\PageVisit;
use App\Models\User;
use App\Services\PageService;
use App\Services\Tracking\CardService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Owner request 2026-12-24: the business card has its own NFC link, QR code and uploaded HTML/ZIP screen. */
class BusinessCardTest extends TestCase
{
    use RefreshDatabase;

    private const UA = ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1'];

    private User $admin;

    private Business $a;

    private Business $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        [$this->a, $this->b] = [Business::factory()->create(['name_en' => 'First', 'default_locale' => 'en']), Business::factory()->create(['name_en' => 'Second', 'default_locale' => 'en'])];
    }

    private function upload(string $html, ?Business $b = null, string $name = 'card.html')
    {
        return $this->actingAs($this->admin)->post(route('admin.websites.bcard.upload', $b ?? $this->a), ['card_file' => UploadedFile::fake()->createWithContent($name, $html)]);
    }

    private function links(?Business $b = null): array
    {
        return app(CardService::class)->ensureBusinessCardLinks($b ?? $this->a);
    }

    private function frame(string $page): string
    {
        preg_match('/<iframe[^>]+src="([^"]+)"/', $page, $m);

        return html_entity_decode($m[1]);
    }

    public function test_links_are_permanent_separate_from_the_main_link_and_unique_per_business(): void
    {
        $main = app(CardService::class)->ensureWebsiteLinks($this->a);
        [$one, $again, $other] = [$this->links(), $this->links(), $this->links($this->b)];

        $this->assertSame($one['nfc']->uid, $again['nfc']->uid);
        $this->assertSame($one['qr']->code, $again['qr']->code);
        $this->assertCount(6, array_unique([$main['nfc']->uid, $main['qr']->code, $one['nfc']->uid, $one['qr']->code, $other['nfc']->uid, $other['qr']->code]));
        $this->assertSame($main['nfc']->uid, app(CardService::class)->ensureWebsiteLinks($this->a)['nfc']->uid);

        $this->upload('<h1>v1</h1>');
        $this->upload('<h1>v2</h1>');
        $this->assertSame($one['nfc']->uid, $this->links()['nfc']->uid);
        $this->actingAs($this->admin)->get(route('admin.websites.edit', $this->a))->assertOk()->assertSee($one['nfc']->tapUrl())->assertSee($one['qr']->url());
    }

    public function test_without_a_file_the_card_opens_the_website_and_with_one_its_own_screen(): void
    {
        $l = $this->links();
        $this->get($l['nfc']->tapUrl(), self::UA)->assertRedirect(route('page.show', ['slug' => $this->a->slug, 'src' => 'nfc']));
        $this->get(route('page.card', $this->a->slug))->assertRedirect(route('page.show', $this->a->slug));

        $this->upload('<body><h1>Amer Card</h1></body>')->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($l['nfc']->tapUrl(), self::UA)->assertRedirect(route('page.card', ['slug' => $this->a->slug, 'src' => 'nfc']));
        $this->get($l['qr']->url(), self::UA)->assertRedirect(route('page.card', ['slug' => $this->a->slug, 'src' => 'qr']));

        $page = $this->get(route('page.card', ['slug' => $this->a->slug, 'src' => 'nfc']), self::UA)->assertOk()->assertSee('sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"', false)->assertDontSee('Amer Card')->getContent();
        $file = $this->get($this->frame($page))->assertOk()->assertSee('Amer Card');
        $this->assertStringContainsString('sandbox allow-scripts', $file->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('allow-same-origin', $file->headers->get('Content-Security-Policy'));

        // Each tap and scan is counted once, on the business card's own link. The main link is not affected.
        $this->assertSame(['nfc' => 2, 'qr' => 1, 'days' => 30], app(CardService::class)->businessCardCounts($this->a, $l));
        $this->assertSame(3, $this->platform(fn () => PageVisit::where('business_id', $this->a->id)->count()));
        $main = app(CardService::class)->ensureWebsiteLinks($this->a);
        $this->get($main['nfc']->tapUrl(), self::UA)->assertRedirect(route('page.show', ['slug' => $this->a->slug, 'src' => 'nfc']));
    }

    public function test_published_links_appear_on_the_card_and_draft_links_do_not(): void
    {
        $pages = app(PageService::class);
        app(\App\Support\Tenancy\TenantContext::class)->forBusiness($this->a->id, function () use ($pages) {
            $page = $pages->ensure($this->a, $this->admin);
            $pages->replaceLinks($page, [['type' => 'instagram', 'url' => 'https://instagram.com/first'], ['type' => 'whatsapp', 'url' => 'https://wa.me/96170000000']], $this->admin);
        });
        $this->upload('<body><a data-astrea-link="whatsapp" href="#">Chat</a><footer>end</footer></body>');
        $url = fn () => \App\Services\Website\BusinessCardService::fileUrl($this->a->fresh());
        $this->get($url())->assertOk()->assertDontSee('/l/', false)->assertDontSee('astrea-links', false);

        app(\App\Support\Tenancy\TenantContext::class)->forBusiness($this->a->id, fn () => $pages->publish($pages->ensure($this->a, $this->admin), $this->admin));
        $live = $this->platform(fn () => PageLink::where('page_version_id', \App\Models\Page::where('business_id', $this->a->id)->value('published_version_id'))->pluck('id', 'type'));
        $html = $this->get($url())->assertOk()->getContent();
        $this->assertStringContainsString('<a href="'.route('track.link', $live['whatsapp']).'"', $html);
        $this->assertSame(1, substr_count($html, route('track.link', $live['whatsapp']).'"'));
        $this->assertStringContainsString(route('track.link', $live['instagram']), $html);
        // The links come below the card.
        $this->assertGreaterThan(strpos($html, 'Chat'), strpos($html, 'astrea-w-links'));
    }

    public function test_zip_replace_and_remove_leave_no_old_file(): void
    {
        $zipPath = tempnam(sys_get_temp_dir(), 'bc');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::OVERWRITE);
        $zip->addFromString('card/index.html', '<link rel="stylesheet" href="a.css"><p>Zip card</p>');
        $zip->addFromString('card/a.css', 'p{color:red}');
        $zip->close();
        $this->actingAs($this->admin)->post(route('admin.websites.bcard.upload', $this->a), ['card_file' => new UploadedFile($zipPath, 'card.zip', 'application/zip', null, true)])->assertSessionHasNoErrors();
        $old = $this->a->fresh()->business_card;
        $url = \App\Services\Website\BusinessCardService::fileUrl($this->a->fresh());
        $this->get($url)->assertOk()->assertSee('Zip card');
        $this->get(dirname($url).'/a.css')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->upload('<p>New</p>');
        $this->assertSame([], Storage::disk('local')->allFiles($old['root']));
        $this->get($url)->assertNotFound();

        $path = $this->a->fresh()->business_card['path'];
        $this->actingAs($this->admin)->delete(route('admin.websites.bcard.remove', $this->a))->assertSessionHasNoErrors();
        $this->assertNull($this->a->fresh()->business_card);
        Storage::disk('local')->assertMissing($path);
        $this->assertSame(3, $this->platform(fn () => AuditLog::whereIn('action', ['business_card.uploaded', 'business_card.removed'])->where('business_id', $this->a->id)->count()));
    }

    public function test_bad_files_are_refused_and_nothing_changes(): void
    {
        $this->upload('<p>Good</p>');
        $before = $this->a->fresh()->business_card;
        $this->upload('x', null, 'card.php')->assertSessionHasErrors('card_file');
        $this->upload('not a zip', null, 'card.zip')->assertSessionHasErrors('card_file');
        $this->actingAs($this->admin)->post(route('admin.websites.bcard.upload', $this->a), ['card_file' => UploadedFile::fake()->create('big.html', 3000)])->assertSessionHasErrors('card_file');
        $this->actingAs($this->admin)->post(route('admin.websites.bcard.upload', $this->a))->assertSessionHasErrors('card_file');
        $this->assertSame($before, $this->a->fresh()->business_card);
    }

    public function test_owner_sees_the_links_but_cannot_upload_and_never_reaches_another_business(): void
    {
        $this->upload('<p>B card</p>', $this->b);
        $owner = User::factory()->owner($this->a)->create();
        $mine = $this->links();
        $other = $this->links($this->b);
        $this->actingAs($owner)->get(route('dashboard.website.edit'))->assertOk()->assertSee($mine['nfc']->tapUrl())->assertDontSee($other['nfc']->uid)->assertDontSee('name="card_file"', false);
        $this->get(route('dashboard.website.bcard.test'))->assertRedirect(route('page.show', ['slug' => $this->a->slug, 'src' => 'test']));
        $this->get(route('dashboard.website.bcard.qr', ['format' => 'svg']))->assertOk();
        $this->post(route('dashboard.website.bcard.upload'), ['card_file' => UploadedFile::fake()->createWithContent('c.html', '<p>x</p>')])->assertForbidden();
        $this->delete(route('dashboard.website.bcard.remove'))->assertForbidden();
        $this->post(route('admin.websites.bcard.upload', $this->b), ['card_file' => UploadedFile::fake()->createWithContent('c.html', '<p>x</p>')])->assertStatus(403);

        // The file of B is never served under A.
        $card = $this->b->fresh()->business_card;
        $this->get("/_bcard/{$this->a->id}/{$card['key']}/index.html")->assertNotFound();
        $this->get("/_bcard/{$this->b->id}/{$card['key']}/index.html")->assertOk();
    }

    public function test_a_suspended_business_does_not_show_its_card(): void
    {
        $this->upload('<p>x</p>');
        $url = \App\Services\Website\BusinessCardService::fileUrl($this->a->fresh());
        $this->a->forceFill(['status' => 'suspended'])->save();
        $this->get(route('page.card', $this->a->slug))->assertStatus(503);
        $this->get($url)->assertNotFound();
    }

    public function test_cards_programmed_for_the_business_card_open_the_same_screen(): void
    {
        $this->assertContains('business_card', NfcCard::PURPOSES);
        $this->upload('<p>x</p>');
        $card = app(CardService::class)->createBatch(1, ['purpose' => 'business_card', 'chip_type' => 'ntag213', 'card_color' => 'black', 'form' => 'card'], $this->a, $this->admin)->first();
        $this->get($card->tapUrl(), self::UA)->assertRedirect(route('page.card', ['slug' => $this->a->slug, 'src' => 'nfc']));
        $this->assertNotSame($card->uid, $this->links()['nfc']->uid);
    }
}
