<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivationRequest extends Model
{
    use BelongsToBusiness, HasFactory;

    protected $fillable = ['bundle_id', 'message'];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }
}
