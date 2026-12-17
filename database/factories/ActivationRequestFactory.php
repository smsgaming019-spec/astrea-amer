<?php

namespace Database\Factories;

use App\Models\ActivationRequest;
use App\Models\Bundle;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivationRequest>
 */
class ActivationRequestFactory extends Factory
{
    protected $model = ActivationRequest::class;

    public function definition(): array
    {
        return ['business_id' => Business::factory(), 'bundle_id' => Bundle::factory(), 'status' => 'pending'];
    }
}
