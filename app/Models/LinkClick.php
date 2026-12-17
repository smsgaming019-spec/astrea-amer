<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** One click on a link of a published business page. Type and address are kept, as links are copied on each publish. */
class LinkClick extends Model
{
    use BelongsToBusiness;

    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['clicked_at' => 'datetime', 'local_date' => 'date'];
    }
}
