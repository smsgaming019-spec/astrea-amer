<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'number' => 'INV-'.Str::upper(Str::random(8)),
            'issue_date' => now()->toDateString(),
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
            'currency' => 'USD',
            'status' => 'issued',
        ];
    }
}
