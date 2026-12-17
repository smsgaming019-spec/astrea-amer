<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Serves uploaded images by their unguessable id. Images were re-encoded on upload, so they are plain WebP. */
class MediaController extends Controller
{
    public function __invoke(string $uuid, TenantContext $tenant): Response
    {
        $media = $tenant->asPlatform(fn () => Media::where('uuid', $uuid)->first());
        abort_if(! $media || ! Storage::disk($media->disk)->exists($media->path), 404);

        return response(Storage::disk($media->disk)->get($media->path), 200, [
            'Content-Type' => $media->mime,
            'Content-Length' => (string) $media->size,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy' => 'same-site',
        ]);
    }
}
