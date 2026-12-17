<?php

namespace App\Services\Tracking;

use App\Models\NfcCard;
use App\Models\QrCode;
use App\Support\Tenancy\TenantContext;
use RuntimeException;

/**
 * Short public IDs for cards and QR codes: 10 characters from an alphabet without look-alikes
 * (no 0/o, 1/l/i). 31^10 ≈ 8×10^14 combinations, so IDs cannot be guessed by counting.
 * Card IDs and QR codes share one namespace because /q/{id} accepts both.
 */
class CodeGenerator
{
    public const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public const LENGTH = 10;

    public const PATTERN = '[A-Za-z0-9]{6,16}';

    public function __construct(private TenantContext $tenant)
    {
    }

    public function unique(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = '';
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $taken = $this->tenant->asPlatform(fn () => NfcCard::where('uid', $code)->exists() || QrCode::where('code', $code)->exists());
            if (! $taken) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique code.');
    }
}
