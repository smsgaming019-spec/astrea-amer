<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Part 6 (black, ivory and gold, motion): both dashboards wear the Ink chrome with the gold mark,
 * motion is armed only when the visitor allows it, plan cards carry their illustrations, and every
 * illustration has a text alternative in both languages.
 */
class DesignMotionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_admin_layout_has_ink_rail_gold_mark_icons_and_motion_switch(): void
    {
        $this->signInAdmin();
        $this->get(route('admin.home'))->assertOk()
            ->assertSee('bg-canvas', false)
            ->assertSee('class="chrome ', false)
            ->assertSee('astrea-symbol-gold.svg', false)
            ->assertSee('class="icon"', false)
            ->assertSee("prefers-reduced-motion: reduce", false)
            ->assertSee('data-reveal-group', false);
    }

    public function test_owner_plans_show_three_illustrations_with_text_in_both_languages(): void
    {
        $business = Business::factory()->create();
        $owner = User::factory()->owner($business)->create();

        foreach (['en', 'ar'] as $locale) {
            $owner->forceFill(['locale' => $locale])->save();
            app()->setLocale($locale);
            $response = $this->actingAs($owner)->get(route('dashboard.plans.index'))->assertOk()
                ->assertSee('chrome chrome-glass', false)
                ->assertSee('astrea-symbol-gold.svg', false)
                ->assertSee('plan-card--premium', false);
            foreach (['essential', 'growth', 'premium'] as $plan) {
                $response->assertSee('data-illus="'.$plan.'"', false)->assertSee(__('plans.illus.'.$plan));
            }
        }
    }

    public function test_arabic_benefit_counts_use_the_right_plural(): void
    {
        app()->setLocale('ar');
        $this->assertSame('5 ميزات', trans_choice('plans.benefits_count', 5, ['count' => 5]));
        $this->assertSame('12 ميزة', trans_choice('plans.benefits_count', 12, ['count' => 12]));
        app()->setLocale('en');
        $this->assertSame('19 benefits', trans_choice('plans.benefits_count', 19, ['count' => 19]));
    }
}
