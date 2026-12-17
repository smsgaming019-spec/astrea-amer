<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Feature extends Model
{
    protected $fillable = ['key', 'name_en', 'name_ar', 'description_en', 'description_ar', 'is_core', 'sort'];

    protected function casts(): array
    {
        return ['is_core' => 'boolean'];
    }

    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class, 'bundle_features');
    }
}
