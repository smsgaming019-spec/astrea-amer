<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Bundle;
use App\Models\Business;
use App\Models\User;
use App\Services\Loyalty\CardDesignService;
use App\Services\Loyalty\LoyaltyService;
use App\Services\SubscriptionService;
use App\Support\CardDesign;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Owner request 2026-12-23: the Super Admin designs every business's loyalty card, or uploads it as HTML/ZIP. */
class LoyaltyCardDesignTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $a;

    private Business $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        [$this->a, $this->b] = [$this->shop('First Shop'), $this->shop('Second Shop')];
    }

    private function shop(string $name): Business
    {
        $b = Business::factory()->create(['name_en' => $name, 'default_locale' => 'en']);
        app(SubscriptionService::class)->create($b, $this->platform(fn () => Bundle::where('key', 'premium')->first()), ['period' => 'monthly', 'amount' => 25, 'currency' => 'USD', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(), 'grace_days' => 3], $this->admin);

        return $b;
    }

    private function form(array $change = []): array
    {
        return array_replace_recursive(['mode' => 'ready', 'icon' => 'cup', 'shape' => 'round', 'frame' => '1', 'logo_mode' => 'none', 'title' => 'ROAST 7', 'subtitle' => 'Coffee', 'colors' => CardDesign::PRESETS['emerald']], $change);
    }

    /** What a customer of this business sees on the card page. */
    private function customerPage(Business $b)
    {
        $s = app(LoyaltyService::class);
        $phone = '+9617'.random_int(1000000, 9999999);
        $s->register($b, 'Rana', $phone, '1234', $s->device($b, str_repeat('d', 40)));
        auth()->logout();
        $this->post(route('loyalty.sign-in', $b->slug), ['phone' => $phone, 'pin' => '1234'])->assertRedirect();

        return $this->get(route('loyalty.show', $b->slug))->assertOk();
    }

    public function test_the_standard_card_is_black_and_gold_with_ticks_from_day_1_to_day_7(): void
    {
        $page = $this->customerPage($this->a)->assertSee('--lc-background:#141213', false)->assertSee('First Shop')->assertSee('0</span> / 7', false);
        for ($i = 1; $i <= 7; $i++) {
            $page->assertSee('Day '.$i);
        }
    }

    public function test_each_business_has_its_own_design(): void
    {
        $this->actingAs($this->admin)->get(route('admin.websites.card.edit', $this->a))->assertOk()->assertSee(__('card.drop'));
        $this->post(route('admin.websites.card.update', $this->a), $this->form())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, AuditLog::where('action', 'loyalty.card_design_saved')->where('business_id', $this->a->id)->count());

        $this->customerPage($this->a)->assertSee('ROAST 7')->assertSee('--lc-background:#143c2d', false)->assertSee('lc--round', false);
        $this->customerPage($this->b)->assertDontSee('ROAST 7')->assertSee('--lc-background:#141213', false);
    }

    public function test_a_logo_only_for_the_card(): void
    {
        $this->actingAs($this->admin);
        $url = route('admin.websites.card.update', $this->a);
        $this->post($url, $this->form(['logo_mode' => 'own']))->assertSessionHasErrors('logo');
        $this->post($url, $this->form(['logo_mode' => 'own', 'logo' => UploadedFile::fake()->image('logo.png', 200, 200)]))->assertSessionHasNoErrors();
        $uuid = app(CardDesignService::class)->of($this->a)['logo'];
        $this->customerPage($this->a)->assertSee(route('media.show', $uuid), false);
        $this->get(route('media.show', $uuid))->assertOk();
    }

    public function test_unreadable_colours_and_wrong_values_are_refused(): void
    {
        $this->actingAs($this->admin);
        $url = route('admin.websites.card.update', $this->a);
        $this->post($url, $this->form(['colors' => ['text' => '#143c2e']]))->assertSessionHasErrors('colors.text');
        $this->post($url, $this->form(['colors' => ['stamp' => 'red;}']]))->assertSessionHasErrors('colors.stamp');
        $this->post($url, $this->form(['icon' => '<script>']))->assertSessionHasErrors('icon');
        $this->post($url, $this->form(['mode' => 'custom']))->assertSessionHasErrors('mode');
        $this->assertNull(app(LoyaltyService::class)->settings($this->a)->card_design);
    }

    public function test_an_uploaded_html_card_is_live_only_after_saving_and_stays_in_the_sandbox(): void
    {
        $this->actingAs($this->admin);
        $html = '<!DOCTYPE html><html><body><div class="day">Day 1</div></body></html>';
        $this->post(route('admin.websites.card.upload', $this->a), ['file' => UploadedFile::fake()->createWithContent('card.html', $html)])->assertSessionHasNoErrors();
        $custom = app(CardDesignService::class)->of($this->a)['custom'];
        $url = CardDesignService::url($this->a, $custom);
        $this->customerPage($this->a)->assertDontSee('lc-frame', false);

        $this->actingAs($this->admin)->post(route('admin.websites.card.update', $this->a), $this->form(['mode' => 'custom']))->assertSessionHasNoErrors();
        $page = $this->customerPage($this->a)->assertSee($url, false)->assertSee('sandbox="allow-scripts', false);
        $this->assertStringNotContainsString('allow-same-origin', $page->getContent());
        $this->assertStringNotContainsString('+9617', $page->getContent(), 'the phone number is never handed to a design');

        $file = $this->get($url)->assertOk()->assertSee('Day 1')->assertSee('astrea-card', false)->assertSee('ASTREA_OWN_LOOK=false', false);
        $this->assertStringStartsWith('sandbox allow-scripts', $file->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('Rana', $file->getContent());
        // The other business cannot be used to reach it, and a wrong key finds nothing.
        $this->get(str_replace("/_card/{$this->a->id}/", "/_card/{$this->b->id}/", $url))->assertNotFound();
        $this->get(str_replace($custom['key'], '00000000-0000-0000-0000-000000000000', $url))->assertNotFound();

        // A new file: the customers go back to the ready card until it is checked and saved; the old file is gone.
        $this->actingAs($this->admin)->post(route('admin.websites.card.upload', $this->a), ['file' => UploadedFile::fake()->createWithContent('new.html', '<style>.is-on{color:red}</style><p>x</p>')])->assertSessionHasNoErrors();
        $this->assertSame('ready', app(CardDesignService::class)->of($this->a)['mode']);
        $this->get($url)->assertNotFound();
        Storage::disk('local')->assertMissing($custom['path']);
        $this->get(CardDesignService::url($this->a, app(CardDesignService::class)->of($this->a)['custom']))->assertSee('ASTREA_OWN_LOOK=true', false);
    }

    public function test_a_zip_card_serves_its_files_and_drops_server_code(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'z');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('card/index.html', '<link rel="stylesheet" href="css/a.css"><div data-astrea-day="1"></div><img src="gone.png">');
        $zip->addFromString('card/css/a.css', '.is-on{color:gold}');
        $zip->addFromString('card/x.php', '<?php echo 1;');
        $zip->close();
        $this->actingAs($this->admin)->post(route('admin.websites.card.upload', $this->a), ['file' => new UploadedFile($path, 'card.zip', 'application/zip', null, true)])->assertSessionHasNoErrors();
        $custom = app(CardDesignService::class)->of($this->a)['custom'];
        $url = CardDesignService::url($this->a, $custom);
        $this->get($url)->assertOk()->assertSee('ASTREA_OWN_LOOK=true', false);
        $this->get(str_replace('index.html', 'css/a.css', $url))->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        $this->get(str_replace('index.html', 'x.php', $url))->assertNotFound();
        $this->get(route('admin.websites.card.edit', $this->a))->assertSee('gone.png')->assertSee('x.php');
        $this->post(route('admin.websites.card.upload', $this->a), ['file' => UploadedFile::fake()->create('card.exe', 5)])->assertSessionHasErrors('file');
        unlink($path);
    }

    public function test_the_downloaded_card_can_be_uploaded_again(): void
    {
        $file = $this->actingAs($this->admin)->get(route('admin.websites.card.download', $this->a))->assertOk()->getContent();
        foreach (['data-astrea-day="1"', 'data-astrea-day="7"', 'data-astrea="count"', '.is-on', 'First Shop'] as $part) {
            $this->assertStringContainsString($part, $file);
        }
        $this->assertStringNotContainsString('@vite', $file);
        $this->post(route('admin.websites.card.upload', $this->a), ['file' => UploadedFile::fake()->createWithContent('card.html', $file)])->assertSessionHasNoErrors();
    }

    public function test_only_the_super_admin_reaches_the_card_design(): void
    {
        $owner = User::factory()->owner($this->a)->create();
        $this->actingAs($owner);
        $this->assertContains($this->get(route('admin.websites.card.edit', $this->a))->status(), [302, 403, 404]);
        $this->post(route('admin.websites.card.update', $this->a), $this->form());
        $this->post(route('admin.websites.card.upload', $this->a), ['file' => UploadedFile::fake()->createWithContent('a.html', '<p>x</p>')]);
        $this->assertNull(app(LoyaltyService::class)->settings($this->a)->card_design);
    }
}
