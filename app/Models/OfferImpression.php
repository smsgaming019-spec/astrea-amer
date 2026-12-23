<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** How many times an offer was really on a visitor's screen on one day. A counter only: nothing about the visitor. */
class OfferImpression extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['local_date' => 'date', 'shown' => 'integer'];
    }
}
