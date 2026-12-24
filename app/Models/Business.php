<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use App\Enums\BusinessStatus;
use Database\Factories\BusinessFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Business extends Model
{
    use HasLocalizedName;

    /** @use HasFactory<BusinessFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'slug', 'name_en', 'name_ar', 'category', 'timezone', 'default_locale', 'currency',
        'contact_phone', 'contact_email', 'address', 'latitude', 'longitude',
        'whatsapp', 'maps_url', 'description_en', 'description_ar',
    ];

    protected function casts(): array
    {
        return [
            'status' => BusinessStatus::class,
            'is_demo' => 'boolean',
            'opening_hours' => 'array',
            'business_card' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Business $business) {
            $business->uuid ??= (string) Str::uuid();
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === BusinessStatus::Active;
    }
}
