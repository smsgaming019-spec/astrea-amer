<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Bundle extends Model
{
    use HasLocalizedName;

    use HasFactory;

    protected $fillable = ['key', 'name_en', 'name_ar', 'description_en', 'description_ar', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'bundle_features');
    }
}
