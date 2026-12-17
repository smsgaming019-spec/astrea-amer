<?php

namespace App\Http\Controllers\Concerns;

use App\Services\Tracking\QrImage;
use Symfony\Component\HttpFoundation\Response;

trait SendsQrImage
{
    /** A QR image as a file download (svg, png or eps), made on our own server. */
    protected function qrDownload(string $url, string $format, string $name): Response
    {
        abort_unless(array_key_exists($format, QrImage::FORMATS), 404);
        $body = app(QrImage::class)->render($url, $format);

        return response($body, 200, [
            'Content-Type' => QrImage::FORMATS[$format],
            'Content-Disposition' => 'attachment; filename="'.preg_replace('/[^a-z0-9-]/i', '-', $name).'.'.$format.'"',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            // An SVG opened directly must never run anything.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ]);
    }
}
