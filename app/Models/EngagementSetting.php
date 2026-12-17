<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/** Bundle Three settings of one business: the Google review link and which cards the page shows. */
class EngagementSetting extends Model
{
    use BelongsToBusiness;

    protected $primaryKey = 'business_id';

    public $incrementing = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['show_review_card' => 'boolean', 'show_survey_card' => 'boolean', 'show_draw_card' => 'boolean'];
    }
}
