<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** One vote: the option index, a per-business device fingerprint (never the raw cookie) and the time. */
class PollVote extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['voted_at' => 'datetime', 'local_date' => 'date', 'option' => 'integer'];
    }
}
