<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The business's short satisfaction survey (one per business). Answers are visible to the business only.
 * Question: {id, type: rating|choice|text, text_en, text_ar, options_en[], options_ar[], required}.
 */
class Survey extends Model
{
    use BelongsToBusiness;

    public const TYPES = ['rating', 'choice', 'text'];

    public const MAX_QUESTIONS = 5;

    public const MAX_OPTIONS = 5;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['questions' => 'array', 'is_active' => 'boolean'];
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public static function questionText(array $q): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? (($q['text_ar'] ?? null) ?: ($q['text_en'] ?? '')) : (($q['text_en'] ?? null) ?: ($q['text_ar'] ?? '')));
    }

    /** @return list<string> */
    public static function options(array $q): array
    {
        $ar = app()->getLocale() === 'ar';
        $en = $q['options_en'] ?? [];
        $arOpts = $q['options_ar'] ?? [];

        return array_values(array_map(fn ($i) => (string) ($ar ? (($arOpts[$i] ?? null) ?: ($en[$i] ?? '')) : (($en[$i] ?? null) ?: ($arOpts[$i] ?? ''))), array_keys($en ?: $arOpts)));
    }
}
