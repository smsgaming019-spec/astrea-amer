<?php

namespace Tests\Feature;

use App\Models\AdminPreview;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PageVersion;
use App\Models\User;
use App\Services\BusinessService;
use App\Services\PageService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 3: the public page, custom HTML sandbox and the Super Admin's audited preview. */
class PublicPageTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->business = Business::factory()->create(['default_locale' => 'en']);
    }

    private function publish(): void
    {
        $pages = app(PageService::class);
        $this->platform(fn () => $pages->publish($pages->ensure($this->business, $this->admin), $this->admin));
    }

    public function test_published_page_is_sessionless_and_bilingual(): void
    {
        $this->publish();
        $res = $this->get('/'.$this->business->slug)->assertOk()->assertSee('lang="en"', false)->assertSee($this->business->name_en);
        $this->assertEmpty($res->headers->getCookies(), 'Public pages must not set cookies.');

        $this->get('/'.$this->business->slug.'?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_unknown_unpublished_and_archived_pages_are_404(): void
    {
        $this->get('/no-such-business')->assertNotFound();
        $this->get('/'.$this->business->slug)->assertNotFound();

        $this->publish();
        $this->platform(fn () => $this->business->delete());
        $this->get('/'.$this->business->slug)->assertNotFound();
    }

    public function test_suspended_business_shows_a_neutral_unavailable_page(): void
    {
        $this->publish();
        $this->platform(fn () => app(BusinessService::class)->changeStatus($this->business, \App\Enums\BusinessStatus::Suspended, $this->admin, 'test'));

        $this->get('/'.$this->business->slug)->assertStatus(503)->assertHeader('Retry-After')->assertSee(__('page.public.unavailable'));
    }

    public function test_reserved_paths_still_reach_the_platform(): void
    {
        $this->get('/login')->assertOk()->assertSee('password', false);
    }

    public function test_custom_html_runs_only_inside_the_sandbox(): void
    {
        $pages = app(PageService::class);
        $html = '<h1>Custom</h1><script>document.cookie</script>';
        $this->platform(function () use ($pages, $html) {
            $page = $pages->ensure($this->business, $this->admin);
            $pages->setCustomHtml($page, $html, $this->admin);
            $pages->publish($page, $this->admin);
        });

        $this->get('/'.$this->business->slug)->assertOk()
            ->assertSee('sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"', false)
            ->assertDontSee('<h1>Custom</h1>', false);

        // The old /embed address forwards to the versioned file address the page now frames.
        $target = $this->get('/'.$this->business->slug.'/embed')->assertRedirect()->headers->get('Location');
        $embed = $this->get($target)->assertOk()->assertSee('<h1>Custom</h1>', false);
        $csp = $embed->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('sandbox allow-scripts', $csp);
        $this->assertStringNotContainsString('allow-same-origin', $csp);
        $this->assertStringContainsString('frame-ancestors', $csp);
        $this->assertEmpty($embed->headers->getCookies());
    }

    public function test_draft_custom_html_needs_a_valid_signature(): void
    {
        $pages = app(PageService::class);
        $draft = $this->platform(function () use ($pages) {
            $page = $pages->ensure($this->business, $this->admin);
            $pages->setCustomHtml($page, '<p>Secret draft</p>', $this->admin);

            return PageVersion::find($page->draft_version_id);
        });

        $this->get('/_sandbox/draft/'.$draft->id)->assertForbidden();
        $this->get(\App\Http\Controllers\PublicPageController::draftEmbedUrl($draft))->assertOk()->assertSee('Secret draft');
    }

    public function test_admin_sets_custom_html_and_preview_is_audited(): void
    {
        $this->actingAs($this->admin);
        $this->get(route('admin.businesses.page', $this->business))->assertOk()->assertSee(__('admin.custom_html'));

        $this->post(route('admin.businesses.page.html', $this->business), ['html' => '<p>Ready-made</p>'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(AuditLog::where('action', 'page.custom_html_set')->exists());

        $this->post(route('admin.businesses.page.preview.start', $this->business), [])->assertSessionHasErrors('reason');
        $this->post(route('admin.businesses.page.preview.start', $this->business), ['reason' => 'Check before publishing'])->assertRedirect();

        $preview = AdminPreview::first();
        $this->assertSame($this->admin->id, $preview->admin_user_id);
        $this->assertTrue(AuditLog::where('action', 'admin.preview_started')->where('business_id', $this->business->id)->exists());
        $this->get(route('admin.businesses.page.preview', [$this->business, $preview]))->assertOk()->assertSee(__('page.public.preview_flag'));

        $this->travel(31)->minutes();
        $this->get(route('admin.businesses.page.preview', [$this->business, $preview]))->assertForbidden();
    }

    public function test_owner_cannot_reach_admin_page_tools(): void
    {
        $owner = User::factory()->owner($this->business)->create();
        $this->actingAs($owner);
        $this->get(route('admin.businesses.page', $this->business))->assertForbidden();
        $this->post(route('admin.businesses.page.html', $this->business), ['html' => '<p>x</p>'])->assertForbidden();
    }
}
