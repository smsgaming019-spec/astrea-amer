<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Every Super Admin route, every method, is closed to everyone else.
 */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, array{0: string, 1: string}> */
    private function adminRoutes(): array
    {
        $out = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->getName() ?? '', 'admin.')) {
                continue;
            }
            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $out[] = [$method, '/'.$uri];
            }
        }

        return $out;
    }

    public function test_there_are_admin_routes_to_check(): void
    {
        $this->assertGreaterThan(40, count($this->adminRoutes()));
    }

    public function test_guests_are_sent_to_login_on_every_admin_route(): void
    {
        foreach ($this->adminRoutes() as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect(route('login'));
        }
    }

    public function test_owners_get_403_on_every_admin_route(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        foreach ($this->adminRoutes() as [$method, $uri]) {
            $this->assertSame(403, $this->call($method, $uri)->status(), "$method $uri");
        }
    }

    public function test_staff_get_403_on_every_admin_route(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        foreach ($this->adminRoutes() as [$method, $uri]) {
            $this->assertSame(403, $this->call($method, $uri)->status(), "$method $uri");
        }
    }

    public function test_super_admin_without_two_factor_is_redirected_everywhere(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        foreach ($this->adminRoutes() as [$method, $uri]) {
            $this->call($method, $uri)->assertRedirect(route('account.security'));
        }
    }
}
