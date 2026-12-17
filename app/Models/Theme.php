<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    use HasLocalizedName;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['tokens' => 'array', 'adjustable' => 'array', 'is_system' => 'boolean', 'is_active' => 'boolean'];
    }
}
