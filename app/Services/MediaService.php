<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Media;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Secure image uploads. Only real JPEG/PNG/WebP images are accepted (checked by content, not name),
 * then fully re-drawn with GD and saved as WebP. Re-encoding strips hidden data (EXIF, GPS) and
 * anything smuggled inside the file. SVG is refused (it can carry scripts).
 * Files live on the private disk and are served only through MediaController.
 */
class MediaService
{
    public const MAX_SIDE = ['logo' => 1024, 'background' => 2400, 'offer' => 1600, 'menu' => 1000, 'prize' => 1024, 'other' => 1600];

    private const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(private AuditLogger $audit, private TenantContext $tenant)
    {
    }

    public function store(Business $business, UploadedFile $file, string $purpose, User $actor): Media
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $info = @getimagesize($file->getRealPath());

        if (! in_array($mime, self::ALLOWED, true) || $info === false || $info[0] < 16 || $info[1] < 16 || $info[0] * $info[1] > 40_000_000) {
            throw ValidationException::withMessages(['file' => __('page.image_invalid')]);
        }

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()),
            'image/png' => @imagecreatefrompng($file->getRealPath()),
            'image/webp' => @imagecreatefromwebp($file->getRealPath()),
        };

        if (! $source) {
            throw ValidationException::withMessages(['file' => __('page.image_invalid')]);
        }

        [$w, $h] = [imagesx($source), imagesy($source)];
        $max = self::MAX_SIDE[$purpose] ?? self::MAX_SIDE['other'];
        $scale = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $canvas = imagecreatetruecolor($nw, $nh);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagewebp($canvas, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        $uuid = (string) Str::uuid();
        $path = "media/{$business->id}/{$uuid}.webp";
        Storage::disk('local')->put($path, $bytes);

        return $this->tenant->forBusiness($business->id, function () use ($business, $purpose, $uuid, $path, $bytes, $nw, $nh, $actor) {
            $media = new Media;
            $media->forceFill([
                'uuid' => $uuid, 'business_id' => $business->id, 'purpose' => $purpose, 'disk' => 'local', 'path' => $path,
                'mime' => 'image/webp', 'size' => strlen($bytes), 'width' => $nw, 'height' => $nh,
                'checksum' => hash('sha256', $bytes), 'uploaded_by' => $actor->id,
            ])->save();

            $this->audit->log('media.uploaded', $media, after: ['purpose' => $purpose, 'size' => $media->size], actor: $actor, businessId: $business->id);

            return $media;
        });
    }

    /** Remove an image that nothing uses any more (file and row). Only for images that are not part of a page version. */
    public function discard(Media $media, User $actor): void
    {
        Storage::disk($media->disk)->delete($media->path);
        $this->audit->log('media.deleted', $media, before: ['purpose' => $media->purpose], actor: $actor, businessId: $media->business_id);
        $media->delete();
    }
}
