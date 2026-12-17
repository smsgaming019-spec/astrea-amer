<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

/**
 * An uploaded image. Stored outside the public folder, re-encoded on upload,
 * served only through MediaController by its unguessable uuid.
 */
class Media extends Model
{
    use BelongsToBusiness;

    protected $table = 'media';

    protected $guarded = ['*'];

    public function url(): string
    {
        return route('media.show', $this->uuid);
    }
}
