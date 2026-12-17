<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Price extends Model
{
    protected $fillable = ['bundle_id', 'period', 'amount', 'currency', 'active_from', 'active_to'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'active_from' => 'date', 'active_to' => 'date'];
    }
}
