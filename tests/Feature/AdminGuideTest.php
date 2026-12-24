<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Support\AdminGuide;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

/** Owner request 2026-12-24: the guide explains every job; it must never name a button that does not exist. */
class AdminGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_guide_is_complete_in_both_languages(): void
    {
        $keys = array_merge(...array_map('array_keys', array_values(AdminGuide::all())));
        foreach (['ar', 'en'] as $lang) {
            $items = Lang::get('guide.items', [], $lang);
            $this->assertEqualsCanonicalizing($keys, array_keys($items));
            foreach ($keys as $key) {
                $guide = AdminGuide::find($key);
                $this->assertCount(count($guide['scenes']), $items[$key]['steps'], "$lang $key: one drawing per step");
                $this->assertTrue(\Illuminate\Support\Facades\Route::has($guide['route']), $key);
                preg_match_all('/\{([a-z0-9_.]+)\}/', implode(' ', $items[$key]['steps']), $m);
                $drawn = array_filter(\Illuminate\Support\Arr::flatten($guide['scenes']), fn ($v) => is_string($v) && str_contains($v, '.'));
                foreach (array_merge($m[1], $drawn) as $name) {
                    $this->assertTrue(Lang::has($name, $lang, false) && is_string(Lang::get($name, [], $lang)), "$lang $key: $name");
                }
            }
        }
    }

    public function test_only_the_super_admin_opens_it_and_every_page_works(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::factory()->superAdmin()->withTwoFactor()->create());
        $index = $this->get(route('admin.guide.index'))->assertOk();
        foreach (AdminGuide::all() as $guides) {
            foreach ($guides as $key => [, $route]) {
                $index->assertSee(route('admin.guide.show', $key), false);
                $this->get(route('admin.guide.show', $key))->assertOk()->assertSee(route($route), false)->assertDontSee('{admin.', false)->assertDontSee('{website.', false);
            }
        }
        $this->get('/admin/guide/nope')->assertNotFound();

        $this->actingAs(User::factory()->owner(Business::factory()->create())->create());
        $this->get(route('admin.guide.index'))->assertStatus(403);
    }
}
