<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123'),
            'role' => Role::Owner,
            'locale' => 'en',
            'status' => AccountStatus::Active,
            'must_set_password' => false,
            'password_set_at' => now(),
            'remember_token' => Str::random(10),
            'business_id' => Business::factory(),
        ];
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => ['role' => Role::SuperAdmin, 'business_id' => null]);
    }

    public function owner(?Business $business = null): static
    {
        return $this->state(fn () => ['role' => Role::Owner] + ($business ? ['business_id' => $business->id] : []));
    }

    public function staff(?Business $business = null): static
    {
        return $this->state(fn () => ['role' => Role::Staff] + ($business ? ['business_id' => $business->id] : []));
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => AccountStatus::Suspended, 'suspended_at' => now()]);
    }

    public function withTwoFactor(): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code-one', 'code-two'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
