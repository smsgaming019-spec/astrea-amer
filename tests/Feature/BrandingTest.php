<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_brand_files_are_served(): void
    {
        foreach (['brand/astrea-logo-gold.svg', 'brand/astrea-logo.png', 'brand/astrea-symbol.svg', 'brand/astrea-symbol.png', 'favicon.ico', 'favicon.svg', 'favicon.png'] as $file) {
            $this->assertFileExists(public_path($file));
            $this->assertGreaterThan(0, filesize(public_path($file)), $file);
        }

        // Shapes only: no scripts or external references inside the artwork.
        foreach (['brand/astrea-logo-gold.svg', 'brand/astrea-symbol.svg', 'favicon.svg'] as $svg) {
            $content = file_get_contents(public_path($svg));
            $this->assertStringNotContainsStringIgnoringCase('<script', $content);
            $this->assertStringNotContainsString('http://www.w3.org/1999/xlink" href="http', $content);
        }
    }

    public function test_sign_in_pages_use_the_official_logo_and_favicon(): void
    {
        foreach (['/login', '/forgot-password'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('brand/astrea-logo-gold.svg', false)
                ->assertSee('alt="ASTREA"', false)
                ->assertSee('favicon.svg', false)
                ->assertDontSee('Temporary text logo');
        }
    }

    public function test_admin_uses_the_official_logo_and_favicon(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->signInAdmin();

        // Light dashboards use the Brand Book ink colourway of the official mark (gold on white is not allowed).
        $this->get('/admin')->assertOk()
            ->assertSee('brand/astrea-symbol-ink.svg', false)
            ->assertDontSee('brand/astrea-symbol-gold.svg', false)
            ->assertSee('favicon.ico', false)
            ->assertDontSee('Temporary text logo');
    }
}
