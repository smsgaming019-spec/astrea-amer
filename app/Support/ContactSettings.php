<?php

namespace App\Support;

use App\Models\Setting;

/**
 * ASTREA's own email and phone on the Contact page (owner request 2026-12-24: he changes them himself).
 * Until the Super Admin saves them once, the values of the environment file are used. A saved empty field is hidden.
 */
final class ContactSettings
{
    public const KEY = 'public_contact';

    /** @return array{email: ?string, phone: ?string} */
    public static function get(): array
    {
        $saved = Setting::whereNull('business_id')->where('key', self::KEY)->value('value');

        return is_array($saved)
            ? ['email' => ($saved['email'] ?? null) ?: null, 'phone' => ($saved['phone'] ?? null) ?: null]
            : ['email' => config('astrea.contact_email') ?: null, 'phone' => config('astrea.contact_phone') ?: null];
    }

    /** Where privacy and data requests go: the private address when set, otherwise the public one. */
    public static function privacyEmail(): ?string
    {
        return config('astrea.privacy_email') ?: self::get()['email'];
    }

    public static function put(array $value): void
    {
        Setting::updateOrCreate(['business_id' => null, 'key' => self::KEY], ['value' => $value]);
    }
}
