<?php

use Carbon\CarbonInterface;

if (! function_exists('fmt_date')) {
    /** Date (and optional time) shown in the given timezone, or the platform timezone. */
    function fmt_date(?CarbonInterface $date, bool $time = false, ?string $tz = null): string
    {
        if (! $date) {
            return '—';
        }

        return $date->copy()->setTimezone($tz ?? config('app.timezone'))->format($time ? 'Y-m-d H:i' : 'Y-m-d');
    }
}

if (! function_exists('fmt_money')) {
    function fmt_money(mixed $amount, ?string $currency): string
    {
        return number_format((float) $amount, $currency === 'LBP' ? 0 : 2).' '.$currency;
    }
}

if (! function_exists('status_class')) {
    /** Visual mark for a status word: on / off / alert. */
    function status_class(?string $status): string
    {
        return match ($status) {
            'active', 'approved', 'paid', 'issued' => 'status-on',
            'suspended', 'grace', 'pending', 'rejected', 'partial', 'lost' => 'status-alert',
            default => 'status-off',
        };
    }
}

if (! function_exists('site_url')) {
    /** A marketing-site address in the current language (Arabic carries ?lang=ar; the site has no session). */
    function site_url(string $name, array $params = []): string
    {
        if (app()->getLocale() === 'ar') {
            $params['lang'] = 'ar';
        }

        return route($name, $params);
    }
}

if (! function_exists('file_size')) {
    /** Human file size without the intl extension (1 decimal, binary units). */
    function file_size(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return ($i === 0 ? (int) $bytes : number_format($bytes, 1)).' '.$units[$i];
    }
}

if (! function_exists('site_card_qr')) {
    /** The QR printed on the drawn website cards: real, it opens this website. Cached for a day. */
    function site_card_qr(): string
    {
        $url = rtrim((string) config('app.url'), '/').'/';

        return \Illuminate\Support\Facades\Cache::remember('site.card-qr.'.md5($url), 86400, fn () => 'data:image/svg+xml;base64,'.base64_encode(app(\App\Services\Tracking\QrImage::class)->render($url, 'svg', 512)));
    }
}
