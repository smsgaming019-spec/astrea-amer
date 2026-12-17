<?php

namespace Tests;

use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** A Super Admin with confirmed two-factor, signed in, with password recently confirmed. */
    protected function signInAdmin(): User
    {
        $admin = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->actingAs($admin);

        return $admin;
    }

    protected function platform(callable $callback): mixed
    {
        return app(TenantContext::class)->asPlatform($callback);
    }
}
