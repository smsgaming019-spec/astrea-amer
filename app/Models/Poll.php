<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A customer poll (Growth): one question, 2–6 options. One vote per phone per poll. Results are private to
 * the business — customers see a thank-you, not the totals. Only one poll is open at a time.
 */
class Poll extends Model
{
    use BelongsToBusiness;

    public const MIN_OPTIONS = 2;

    public const MAX_OPTIONS = 6;

    public const MAX = 50;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['options' => 'array', 'opened_at' => 'datetime', 'closes_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function getLabelAttribute(): string
    {
        $ar = app()->getLocale() === 'ar';

        return (string) ($ar ? ($this->question_ar ?: $this->question_en) : ($this->question_en ?: $this->question_ar));
    }

    /** @return list<string> option texts in the current language */
    public function optionLabels(): array
    {
        $ar = app()->getLocale() === 'ar';

        return array_map(fn ($o) => (string) ($ar ? (($o['ar'] ?? '') ?: ($o['en'] ?? '')) : (($o['en'] ?? '') ?: ($o['ar'] ?? ''))), $this->options ?? []);
    }

    /** draft | open | closed. An open poll past its closing time counts as closed. */
    public function state(?\DateTimeInterface $at = null): string
    {
        if ($this->status === 'open' && $this->closes_at && $this->closes_at <= ($at ?? now())) {
            return 'closed';
        }

        return $this->status;
    }
}
