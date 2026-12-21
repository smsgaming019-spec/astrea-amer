<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PageVersion extends Model
{
    use BelongsToBusiness;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['settings' => 'array', 'import_report' => 'array', 'published_at' => 'datetime'];
    }

    public function links(): HasMany
    {
        return $this->hasMany(PageLink::class)->orderBy('sort')->orderBy('id');
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }
}
