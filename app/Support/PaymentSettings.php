<?php

namespace App\Support;

use App\Models\Setting;

/**
 * How owners pay for a plan (no online payment): instructions written by the Super Admin in both
 * languages, and whether a receipt upload is required with a request. Platform-wide setting.
 */
final class PaymentSettings
{
    public const KEY = 'payment_instructions';

    /** @return array{en: string, ar: string, receipt_required: bool} */
    public static function get(): array
    {
        $v = Setting::whereNull('business_id')->where('key', self::KEY)->value('value') ?? [];

        return ['en' => (string) ($v['en'] ?? ''), 'ar' => (string) ($v['ar'] ?? ''), 'receipt_required' => (bool) ($v['receipt_required'] ?? false)];
    }

    public static function text(): string
    {
        $v = self::get();

        return app()->getLocale() === 'ar' ? ($v['ar'] ?: $v['en']) : ($v['en'] ?: $v['ar']);
    }

    public static function put(array $value): void
    {
        Setting::updateOrCreate(['business_id' => null, 'key' => self::KEY], ['value' => $value]);
    }
}
