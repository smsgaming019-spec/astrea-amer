<?php

namespace App\Services\Tracking;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A custom destination must be https and must not point back to an ASTREA tracking address (no loops). */
class DestinationRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $parts = parse_url((string) $value);
        if (! is_string($value) || strlen($value) > 500 || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || ! filter_var($value, FILTER_VALIDATE_URL)) {
            $fail(__('nfc.destination_invalid'));

            return;
        }
        $own = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (strcasecmp($parts['host'], (string) $own) === 0 && preg_match('#^/(t|q|l)/#', $parts['path'] ?? '')) {
            $fail(__('nfc.destination_loop'));
        }
    }
}
