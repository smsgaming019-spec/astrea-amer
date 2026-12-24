<?php

namespace App\Services\Website;

use App\Models\Business;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The business card of a business (owner request 2026-12-24): an uploaded HTML/ZIP screen at DOMAIN/slug/card,
 * opened by its own NFC link and QR code. One per business. Without a file those links open the website.
 * The file runs only in the sandbox, exactly like an uploaded website design.
 */
class BusinessCardService
{
    public function __construct(private SiteImporter $importer, private WidgetInjector $injector, private TenantContext $tenant, private AuditLogger $audit)
    {
    }

    /** Stores the file and shows it to visitors at once; the links stay the same. */
    public function upload(Business $business, UploadedFile $file, User $actor): array
    {
        [$path, $root, $report] = strtolower($file->getClientOriginalExtension()) === 'zip'
            ? $this->importer->importZip($business->id, $file) : $this->importer->importHtml($business->id, $file);

        $card = [
            'key' => pathinfo($root ?? $path, PATHINFO_FILENAME), 'path' => $path, 'root' => $root, 'uploaded_at' => now()->toIso8601String(),
            'report' => array_intersect_key($report, array_flip(['kind', 'file', 'files', 'missing', 'root_relative', 'skipped'])),
        ];
        $this->replace($business, $card, $actor, 'business_card.uploaded');

        return $card;
    }

    public function remove(Business $business, User $actor): void
    {
        $this->replace($business, null, $actor, 'business_card.removed');
    }

    /** Address of the uploaded screen (sandbox host in production). */
    public static function fileUrl(Business $business): string
    {
        return rtrim((string) (config('astrea.sandbox_url') ?: config('app.url')), '/')."/_bcard/{$business->id}/{$business->business_card['key']}/".self::entry($business->business_card);
    }

    public static function entry(array $card): string
    {
        return $card['root'] ? substr($card['path'], strlen($card['root']) + 1) : 'index.html';
    }

    /** The uploaded screen with the links of the PUBLISHED website (a draft's links are never shown to visitors). */
    public function html(Business $business): string
    {
        $html = (string) Storage::disk('local')->get($business->business_card['path']);
        $version = $this->tenant->forBusiness($business->id, function () use ($business) {
            $id = Page::where('business_id', $business->id)->value('published_version_id');

            return $id ? PageVersion::with('links')->find($id) : null;
        });

        return $version ? $this->injector->injectLinks($html, $version) : $html;
    }

    private function replace(Business $business, ?array $card, User $actor, string $action): void
    {
        $old = DB::transaction(function () use ($business, $card, $actor, $action) {
            $row = Business::whereKey($business->id)->lockForUpdate()->firstOrFail();
            $old = $row->business_card;
            $row->forceFill(['business_card' => $card])->save();
            $summary = fn (?array $c) => $c ? ['file' => $c['report']['file'] ?? null, 'files' => $c['report']['files'] ?? 1, 'key' => $c['key']] : null;
            $this->audit->log($action, $row, ['business_card' => $summary($old)], ['business_card' => $summary($card)], $actor, $row->id);

            return $old;
        });
        $business->refresh();
        // Only after the new one is saved: visitors never meet a missing file.
        if ($old) {
            $old['root'] ? Storage::disk('local')->deleteDirectory($old['root']) : Storage::disk('local')->delete($old['path']);
        }
    }
}
