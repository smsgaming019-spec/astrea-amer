<?php

namespace Database\Factories;

use App\Models\Bundle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Bundle>
 */
class BundleFactory extends Factory
{
    protected $model = Bundle::class;

    public function definition(): array
    {
        return ['key' => 'b_'.Str::lower(Str::random(8)), 'name_en' => 'Test bundle', 'name_ar' => 'باقة تجريبية'];
    }
}
