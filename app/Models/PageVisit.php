<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** One real request that opened a business page (or tapped/scanned its card). Never estimated. */
class PageVisit extends Model
{
    use BelongsToBusiness;

    public const SOURCES = ['nfc', 'qr', 'direct'];

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['visited_at' => 'datetime', 'local_date' => 'date'];
    }
}
