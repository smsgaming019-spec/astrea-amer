<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Services\PageService;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** What the scan of every page found (owner request 2026-12-24). */
class SiteScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_page_is_offered_only_when_the_website_is_live(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();
        [$live, $draft] = [Business::factory()->create(), Business::factory()->create()];
        app(TenantContext::class)->forBusiness($live->id, function () use ($live, $admin) {
            $pages = app(PageService::class);
            $pages->publish($pages->ensure($live, $admin), $admin);
        });

        $this->actingAs($admin)->get(route('admin.businesses.index'))->assertOk()
            ->assertSee('href="'.route('page.show', $live->slug).'"', false)
            ->assertDontSee('href="'.route('page.show', $draft->slug).'"', false)
            ->assertSee('href="'.route('admin.websites.edit', $draft).'"', false);
    }

    public function test_every_recorded_action_has_a_name_in_both_languages(): void
    {
        $code = '';
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path())) as $file) {
            $code .= $file->isFile() && $file->getExtension() === 'php' ? file_get_contents($file->getPathname()) : '';
        }
        preg_match_all('/->log\(\s*(?:\$\w+ \? )?\'([a-z_0-9]+\.[a-z_0-9]+[a-z0-9])\'(?: : \'([a-z_0-9]+\.[a-z_0-9]+)\')?/', $code, $m);
        $actions = array_unique(array_filter([...$m[1], ...$m[2]]));
        $this->assertGreaterThan(80, count($actions));
        [$en, $ar] = [require lang_path('en/activity.php'), require lang_path('ar/activity.php')];
        $this->assertSame([], array_values(array_diff($actions, array_keys($en))));
        $this->assertSame(array_keys($en), array_keys($ar));
    }

    public function test_the_nfc_menu_link_leads_to_its_section(): void
    {
        $html = $this->get(route('site.how'))->assertOk()->getContent();
        $this->assertStringContainsString('#nfc-technology"', $html);
        $this->assertSame(1, substr_count($html, 'id="nfc-technology"'));
        $this->assertSame(1, substr_count($html, 'id="nfc"')); // the drawing, not the section
    }
}
