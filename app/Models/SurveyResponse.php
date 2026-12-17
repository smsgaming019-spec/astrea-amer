<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class SurveyResponse extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $hidden = ['device_hash'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'submitted_at' => 'datetime', 'local_date' => 'date'];
    }
}
