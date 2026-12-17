<?php

namespace App\Services\Tracking;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\EpsImageBackEnd;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * QR images for print and screen, made on our own server (no external service).
 * Black on white, error correction level M, a 4-module quiet zone as the standard asks.
 */
class QrImage
{
    public const FORMATS = ['svg' => 'image/svg+xml', 'png' => 'image/png', 'eps' => 'application/postscript'];

    public function render(string $text, string $format, int $size = 1024): string
    {
        return match ($format) {
            'svg' => (new Writer(new ImageRenderer(new RendererStyle($size, 4), new SvgImageBackEnd)))->writeString($text, 'UTF-8', ErrorCorrectionLevel::M()),
            'eps' => (new Writer(new ImageRenderer(new RendererStyle($size, 4), new EpsImageBackEnd)))->writeString($text, 'UTF-8', ErrorCorrectionLevel::M()),
            'png' => $this->png($text, $size),
        };
    }

    /** PNG drawn with GD from the QR matrix (Imagick is not installed). */
    private function png(string $text, int $size): string
    {
        $matrix = Encoder::encode($text, ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $modules = $matrix->getWidth();
        $quiet = 4;
        $scale = max(1, intdiv($size, $modules + 2 * $quiet));
        $px = ($modules + 2 * $quiet) * $scale;

        $img = imagecreate($px, $px);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);
        for ($y = 0; $y < $modules; $y++) {
            for ($x = 0; $x < $modules; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $x0 = ($x + $quiet) * $scale;
                    $y0 = ($y + $quiet) * $scale;
                    imagefilledrectangle($img, $x0, $y0, $x0 + $scale - 1, $y0 + $scale - 1, $black);
                }
            }
        }
        ob_start();
        imagepng($img, null, 9);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
