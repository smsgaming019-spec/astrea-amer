<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Feature extends Model
{
    use HasLocalizedName;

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
