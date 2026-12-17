<?php

namespace Database\Factories;

use App\Enums\BusinessStatus;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    protected $model = Business::class;

    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'name_en' => $name,
            'timezone' => 'Asia/Beirut',
            'default_locale' => 'en',
            'currency' => 'USD',
            'status' => BusinessStatus::Active,
            'is_demo' => false,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn () => ['status' => BusinessStatus::Suspended]);
    }
}
