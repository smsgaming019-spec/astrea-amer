<?php

namespace Tests\Feature;

use App\Enums\BusinessStatus;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\LinkClick;
use App\Models\NfcCard;
use App\Models\PageLink;
use App\Models\PageVisit;
use App\Models\Permission;
use App\Models\QrCode;
use App\Models\User;
use App\Services\BusinessService;
use App\Services\PageService;
use App\Services\Tracking\CardService;
use App\Support\Tenancy\TenantViolation;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 4: NFC and QR center — managed redirects, honest counting, analytics, isolation. */
class NfcQrTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1';

    private User $admin;

    private Business $business;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['timezone' => 'Asia/Beirut']);
        $this->owner = User::factory()->owner($this->business)->create();
        $pages = app(PageService::class);
        $this->platform(function () use ($pages) {
            $page = $pages->ensure($this->business, $this->admin);
            $pages->replaceLinks($page, [['type' => 'instagram', 'url' => 'https://instagram.com/x', 'is_visible' => true]], $this->admin);
            $pages->publish($page, $this->admin);
        });
    }

    private function card(?Business $business = null, array $attrs = []): NfcCard
    {
        return app(CardService::class)->createBatch(1, $attrs + ['purpose' => 'main_page', 'chip_type' => 'ntag215', 'card_color' => 'black', 'form' => 'card'], $business ?? $this->business, $this->admin)->first();
    }

    private function phone(): static
    {
        return $this->withHeader('User-Agent', self::PHONE);
    }

    private function visits(?string $source = null): int
    {
        return $this->platform(fn () => PageVisit::when($source, fn ($q) => $q->where('source', $source))->count());
    }

    public function test_nfc_tap_redirects_without_caching_and_counts_once(): void
    {
        $card = $this->card();
        $res = $this->phone()->get('/t/'.$card->uid);
        $res->assertStatus(302)->assertRedirect(route('page.show', ['slug' => $this->business->slug, 'src' => 'nfc']));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertEmpty($res->headers->getCookies());

        // Following the redirect must not count the same visit again as "direct".
        $this->phone()->get(route('page.show', ['slug' => $this->business->slug, 'src' => 'nfc']))->assertOk();
        $this->assertSame(1, $this->visits());
        $this->assertSame(1, $this->visits('nfc'));

        $visit = $this->platform(fn () => PageVisit::first());
        $this->assertSame($card->id, $visit->nfc_card_id);
        $this->assertSame(now('Asia/Beirut')->toDateString(), $visit->local_date->toDateString());
        $this->assertNotSame('127.0.0.1', $visit->ip_hash);
        $this->assertSame(64, strlen($visit->ip_hash));
    }

    public function test_printed_qr_on_card_and_standalone_qr_are_counted_as_qr(): void
    {
        $card = $this->card();
        $this->phone()->get('/q/'.$card->uid)->assertRedirect(route('page.show', ['slug' => $this->business->slug, 'src' => 'qr']));

        $qr = app(CardService::class)->ensureMainQr($this->business);
        $this->phone()->get('/q/'.strtoupper($qr->code))->assertStatus(302);

        $this->assertSame(2, $this->visits('qr'));
        $this->assertSame(0, $this->visits('nfc'));
    }

    public function test_direct_visits_count_and_robots_and_prefetch_do_not(): void
    {
        $this->phone()->get('/'.$this->business->slug)->assertOk();
        $this->withHeader('User-Agent', 'WhatsApp/2.23.20.0 A')->get('/'.$this->business->slug)->assertOk();
        $this->withHeader('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->get('/'.$this->business->slug)->assertOk();
        $this->withHeaders(['User-Agent' => self::PHONE, 'Sec-Purpose' => 'prefetch'])->get('/'.$this->business->slug)->assertOk();
        $this->withHeader('User-Agent', '')->get('/'.$this->business->slug)->assertOk();

        $this->assertSame(1, $this->visits('direct'));
    }

    public function test_destination_changes_without_reprogramming_and_is_audited(): void
    {
        $card = $this->card();
        $this->actingAs($this->admin)->put(route('admin.nfc.update', $card), ['destination_url' => 'https://example.com/menu.pdf'])->assertSessionHasNoErrors();
        $this->assertTrue(AuditLog::where('action', 'nfc.destination_changed')->exists());

        $this->phone()->get('/t/'.$card->uid)->assertRedirect('https://example.com/menu.pdf');

        foreach (['http://example.com', 'javascript:alert(1)', config('app.url').'/t/'.$card->uid, 'not a url'] as $bad) {
            $this->put(route('admin.nfc.update', $card), ['destination_url' => $bad])->assertSessionHasErrors('destination_url');
        }
    }

    public function test_inactive_lost_unassigned_and_unknown_cards_show_a_neutral_page(): void
    {
        $stock = app(CardService::class)->createBatch(1, ['purpose' => 'main_page', 'chip_type' => 'ntag213', 'card_color' => 'white', 'form' => 'card'], null, $this->admin)->first();
        $this->assertSame('unassigned', $stock->status);
        $this->phone()->get('/t/'.$stock->uid)->assertNotFound()->assertSee(__('nfc.public.inactive'));

        $card = $this->card();
        app(CardService::class)->setStatus($card, 'lost', $this->admin, 'stolen');
        $this->phone()->get('/t/'.$card->uid)->assertNotFound();
        $this->phone()->get('/t/zzzzzzzzzz')->assertNotFound();
        $this->assertSame(0, $this->visits());
    }

    public function test_suspended_business_cards_lead_to_unavailable_page_without_counting(): void
    {
        $card = $this->card();
        $this->platform(fn () => app(BusinessService::class)->changeStatus($this->business, BusinessStatus::Suspended, $this->admin, 'test'));
        $this->phone()->get('/t/'.$card->uid)->assertStatus(302);
        $this->assertSame(0, $this->visits());
    }

    public function test_chip_counter_is_recorded_as_a_signal_and_only_moves_forward(): void
    {
        $card = $this->card();
        $this->phone()->get('/t/'.$card->uid.'?c=00000A');
        $this->phone()->get('/t/'.$card->uid.'?c=000005');
        $this->phone()->get('/t/'.$card->uid.'?c=nothex');

        $this->assertSame(10, $this->platform(fn () => $card->fresh()->last_chip_counter));
        $this->assertSame([10, 5, null], $this->platform(fn () => PageVisit::orderBy('id')->pluck('chip_counter')->all()));
    }

    public function test_loyalty_cards_need_the_unlocked_feature_and_say_they_are_not_ready(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->card(null, ['purpose' => 'loyalty']);
    }

    public function test_link_clicks_are_counted_and_redirect(): void
    {
        $link = $this->platform(fn () => PageLink::where('page_version_id', \App\Models\Page::where('business_id', $this->business->id)->value('published_version_id'))->first());
        $this->phone()->get('/'.$this->business->slug)->assertSee(route('track.link', $link->id), false);

        $this->phone()->get('/l/'.$link->id)->assertRedirect('https://instagram.com/x');
        $click = $this->platform(fn () => LinkClick::first());
        $this->assertSame($this->business->id, $click->business_id);
        $this->assertSame('instagram', $click->link_type);

        // A link of a draft (not published) version is not reachable.
        $draftLink = $this->platform(function () {
            $pages = app(PageService::class);
            $page = $pages->ensure($this->business, $this->admin);
            $pages->replaceLinks($page, [['type' => 'custom', 'url' => 'https://draft.example', 'is_visible' => true]], $this->admin);

            return PageLink::where('url', 'https://draft.example')->first();
        });
        $this->get('/l/'.$draftLink->id)->assertNotFound();
    }

    public function test_owner_sees_only_own_cards_and_qr_and_downloads_images(): void
    {
        $mine = $this->card(null, ['label' => 'Front counter']);
        $other = Business::factory()->create();
        $theirs = $this->card($other, ['label' => 'Their card']);
        $theirQr = app(CardService::class)->ensureMainQr($other);

        $this->actingAs($this->owner)->get(route('dashboard.cards.index'))->assertOk()->assertSee('Front counter')->assertDontSee('Their card');
        $this->get(route('dashboard.cards.card-qr', [$mine, 'png']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $svg = $this->get(route('dashboard.cards.card-qr', [$mine, 'svg']))->assertOk();
        $this->assertStringContainsString('<svg', $svg->getContent());
        $this->get(route('dashboard.cards.card-qr', [$mine, 'eps']))->assertOk();

        $this->get(route('dashboard.cards.card-qr', [$theirs, 'png']))->assertNotFound();
        $this->get(route('dashboard.cards.qr-image', [$theirQr, 'png']))->assertNotFound();
    }

    public function test_owner_cannot_create_or_move_cards(): void
    {
        $card = $this->card();
        $this->actingAs($this->owner);
        $this->post(route('admin.nfc.store'), ['count' => 5])->assertForbidden();
        $this->put(route('admin.nfc.update', $card), ['destination_url' => 'https://evil.example'])->assertForbidden();

        $this->expectException(TenantViolation::class);
        app(\App\Support\Tenancy\TenantContext::class)->forBusiness($this->business->id, function () use ($card) {
            NfcCard::find($card->id)->forceFill(['business_id' => Business::factory()->create()->id])->save();
        });
    }

    /** Analytics is a Growth benefit (12). */
    private function growth(): void
    {
        app(\App\Services\SubscriptionService::class)->create($this->business, \App\Models\Bundle::where('key', 'growth')->first(), ['amount' => 15, 'currency' => 'USD', 'period' => 'monthly', 'starts_at' => now()->subDay(), 'expires_at' => null, 'grace_days' => 3], $this->admin);
    }

    public function test_analytics_are_a_growth_benefit(): void
    {
        $this->actingAs($this->owner)->get(route('dashboard.analytics'))->assertForbidden();
        $this->growth();
        $this->get(route('dashboard.analytics'))->assertOk();
    }

    public function test_analytics_show_real_counts_by_source_and_export_csv(): void
    {
        $this->growth();
        $card = $this->card();
        $this->phone()->get('/t/'.$card->uid);
        $this->phone()->get('/t/'.$card->uid);
        $this->phone()->get('/q/'.$card->uid);
        $this->phone()->get('/'.$this->business->slug);

        $this->actingAs($this->owner)->get(route('dashboard.analytics'))->assertOk()
            ->assertViewHas('a', fn ($a) => $a['total'] === 4 && $a['nfc'] === 2 && $a['qr'] === 1 && $a['direct'] === 1);

        $csv = $this->get(route('dashboard.analytics.csv'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->getContent();
        $this->assertStringContainsString('date,nfc_taps,qr_scans,direct,total_visits', $csv);
        $this->assertStringContainsString(now('Asia/Beirut')->toDateString().',2,1,1,4', $csv);

        // Bad and huge date ranges are clamped, never errors.
        $this->get(route('dashboard.analytics', ['from' => 'nope', 'to' => '2999-01-01']))->assertOk();
        $this->get(route('dashboard.analytics', ['from' => '2000-01-01']))->assertOk()->assertViewHas('a', fn ($a) => count($a['days']) <= 366);
    }

    public function test_analytics_never_mix_businesses_and_respect_staff_permission(): void
    {
        $this->growth();
        $other = Business::factory()->create();
        $theirCard = $this->card($other);
        $this->phone()->get('/t/'.$theirCard->uid);

        $this->actingAs($this->owner)->get(route('dashboard.analytics'))->assertViewHas('a', fn ($a) => $a['total'] === 0);

        $staff = User::factory()->staff($this->business)->create();
        $this->actingAs($staff)->get(route('dashboard.analytics'))->assertForbidden();
        $this->get(route('dashboard.cards.index'))->assertForbidden();
        $staff->permissions()->sync(Permission::where('key', 'analytics.view')->pluck('id'));
        $this->actingAs($staff->fresh())->get(route('dashboard.analytics'))->assertOk();
    }

    public function test_admin_center_screens_batch_export_assign_and_status(): void
    {
        $this->actingAs($this->admin);
        foreach (['en', 'ar'] as $locale) {
            $this->admin->forceFill(['locale' => $locale])->save();
            $this->get(route('admin.nfc.index'))->assertOk();
            $this->get(route('admin.nfc.create'))->assertOk();
            $this->get(route('admin.businesses.analytics', $this->business))->assertOk();
        }

        $this->post(route('admin.nfc.store'), ['count' => 3, 'purpose' => 'main_page', 'chip_type' => 'ntag213', 'card_color' => 'white', 'form' => 'stand'])->assertRedirect();
        $this->post(route('admin.nfc.store'), ['count' => 501, 'purpose' => 'main_page', 'chip_type' => 'ntag213', 'card_color' => 'white', 'form' => 'card'])->assertSessionHasErrors('count');
        $cards = $this->platform(fn () => NfcCard::orderBy('id')->get());
        $this->assertCount(3, $cards);
        $this->assertCount(3, $cards->pluck('uid')->unique());
        $this->assertTrue($cards->every(fn ($c) => preg_match('/^[a-z2-9]{10}$/', $c->uid) && $c->status === 'unassigned'));

        $csv = $this->get(route('admin.nfc.export'))->assertOk()->getContent();
        $this->assertStringContainsString(route('track.nfc', $cards[0]->uid), $csv);

        $card = $cards[0];
        $this->get(route('admin.nfc.show', $card))->assertOk();
        $this->post(route('admin.nfc.assign', $card), ['business_id' => $this->business->id, 'purpose' => 'main_page'])->assertSessionHasNoErrors();
        $this->assertSame('active', $this->platform(fn () => $card->fresh()->status));
        $this->post(route('admin.nfc.status', $card), ['status' => 'inactive'])->assertSessionHasNoErrors();
        $this->post(route('admin.nfc.unassign', $card), [])->assertSessionHasErrors('reason');
        $this->post(route('admin.nfc.unassign', $card), ['reason' => 'Returned'])->assertSessionHasNoErrors();
        $this->assertNull($this->platform(fn () => $card->fresh()->business_id));
        $this->assertSame(['nfc.assigned', 'nfc.status_changed', 'nfc.unassigned'], AuditLog::where('subject_id', $card->id)->where('action', 'like', 'nfc.%')->orderBy('id')->pluck('action')->all());

        $this->post(route('admin.nfc.qr.store'), ['business_id' => $this->business->id, 'label' => 'Table 4'])->assertSessionHasNoErrors();
        $qr = $this->platform(fn () => QrCode::where('label', 'Table 4')->first());
        $this->get(route('admin.nfc.qr.image', [$qr, 'eps']))->assertOk();
        $this->put(route('admin.nfc.qr.update', $qr), ['label' => 'Table 4', 'status' => 'inactive'])->assertSessionHasNoErrors();
        $this->phone()->get('/q/'.$qr->code)->assertNotFound();
    }

    public function test_tracking_paths_cannot_be_business_addresses(): void
    {
        foreach (['t', 'q', 'l'] as $reserved) {
            $this->assertContains($reserved, config('astrea.reserved_slugs'));
        }
    }
}
