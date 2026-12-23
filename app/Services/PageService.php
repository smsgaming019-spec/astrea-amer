<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Page;
use App\Models\PageLink;
use App\Models\PageVersion;
use App\Models\Theme;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The business page: one working draft (version_no 0) that the owner edits, and numbered
 * published versions. Publishing copies the draft; the previous published version is archived
 * and can be restored into the draft later. Visitors only ever see the published version.
 */
class PageService
{
    public const DEFAULT_COLORS = ['background' => '#ffffff', 'text' => '#0a0a0a', 'accent' => '#d6001c'];

    public function __construct(private AuditLogger $audit, private TenantContext $tenant)
    {
    }

    /** The page of a business, created with an empty draft the first time. */
    /** @param array $initial extra draft settings for a NEW page only (e.g. every website feature off for a new website) */
    public function ensure(Business $business, ?User $actor = null, array $initial = []): Page
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $actor, $initial) {
            Business::whereKey($business->id)->lockForUpdate()->first();

            $page = Page::with('draft')->where('business_id', $business->id)->first();
            if ($page && $page->draft) {
                return $page;
            }

            if (! $page) {
                $page = new Page;
                $page->forceFill([
                    'business_id' => $business->id,
                    'theme_id' => Theme::where('key', 'astrea-base')->value('id'),
                ])->save();
            }

            $draft = new PageVersion;
            $draft->forceFill([
                'business_id' => $business->id, 'page_id' => $page->id, 'version_no' => 0, 'status' => 'draft',
                'mode' => 'builder', 'settings' => array_replace($this->defaults($business), $initial), 'created_by' => $actor?->id,
            ])->save();

            $page->forceFill(['draft_version_id' => $draft->id])->save();

            return $page->load('draft');
        }));
    }

    public function defaults(Business $business): array
    {
        return [
            'headline_en' => $business->name_en,
            'headline_ar' => $business->name_ar,
            'intro_en' => $business->description_en ? \Illuminate\Support\Str::limit($business->description_en, 280, '') : null,
            'intro_ar' => $business->description_ar ? \Illuminate\Support\Str::limit($business->description_ar, 280, '') : null,
            'logo' => null,
            'background_image' => null,
            'colors' => self::DEFAULT_COLORS,
            'show_contact' => true,
        ];
    }

    public function updateDraft(Page $page, array $settings, User $actor): PageVersion
    {
        return DB::transaction(function () use ($page, $settings, $actor) {
            $draft = PageVersion::whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $before = $draft->settings;
            $draft->forceFill(['settings' => array_replace($draft->settings, $settings)])->save();
            $this->audit->log('page.draft_updated', $draft, before: $before, after: $draft->settings, actor: $actor, businessId: $page->business_id);

            return $draft;
        });
    }

    /** @param array<int, array{type: string, url: string, label_en?: ?string, label_ar?: ?string, note_en?: ?string, note_ar?: ?string, icon?: ?string, is_visible?: bool}> $links */
    public function replaceLinks(Page $page, array $links, User $actor): void
    {
        DB::transaction(function () use ($page, $links, $actor) {
            $draft = PageVersion::whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $before = $draft->links()->get(['type', 'url'])->toArray();
            $draft->links()->delete();

            foreach (array_values($links) as $i => $link) {
                (new PageLink)->forceFill([
                    'business_id' => $page->business_id, 'page_version_id' => $draft->id, 'type' => $link['type'], 'url' => $link['url'],
                    'label_en' => $link['label_en'] ?? null, 'label_ar' => $link['label_ar'] ?? null,
                    'note_en' => $link['note_en'] ?? null, 'note_ar' => $link['note_ar'] ?? null, 'icon' => ($link['icon'] ?? null) ?: null,
                    'sort' => $i, 'is_visible' => (bool) ($link['is_visible'] ?? true),
                ])->save();
            }

            $this->audit->log('page.links_updated', $draft, before: ['links' => $before], after: ['links' => array_map(fn ($l) => ['type' => $l['type'], 'url' => $l['url']], $links)], actor: $actor, businessId: $page->business_id);
        });
    }

    public function publish(Page $page, User $actor): PageVersion
    {
        return DB::transaction(function () use ($page, $actor) {
            $page = Page::whereKey($page->id)->lockForUpdate()->firstOrFail();
            $draft = PageVersion::with('links')->findOrFail($page->draft_version_id);
            $next = (int) PageVersion::where('page_id', $page->id)->max('version_no') + 1;

            $version = $this->copy($draft, $page, ['version_no' => $next, 'status' => 'published', 'published_by' => $actor->id, 'published_at' => now(), 'created_by' => $actor->id]);

            PageVersion::where('page_id', $page->id)->where('status', 'published')->whereKeyNot($version->id)->update(['status' => 'archived']);
            $page->forceFill(['published_version_id' => $version->id])->save();

            $this->audit->log('page.published', $version, after: ['version_no' => $next, 'mode' => $version->mode], actor: $actor, businessId: $page->business_id);

            return $version;
        });
    }

    /** Copy an earlier version back into the draft. Nothing goes live until the owner publishes again. */
    public function restore(Page $page, PageVersion $version, User $actor): PageVersion
    {
        if ($version->page_id !== $page->id || $version->status === 'draft') {
            throw ValidationException::withMessages(['version' => __('page.version_invalid')]);
        }

        return DB::transaction(function () use ($page, $version, $actor) {
            $draft = PageVersion::whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $draft->forceFill(['settings' => $version->settings, 'mode' => $version->mode, 'custom_html_path' => $version->custom_html_path, 'asset_root' => $version->asset_root, 'import_report' => $version->import_report])->save();
            $draft->links()->delete();
            foreach ($version->links as $link) {
                $link->replicate()->forceFill(['page_version_id' => $draft->id])->save();
            }

            $this->audit->log('page.version_restored', $draft, after: ['from_version' => $version->version_no], actor: $actor, businessId: $page->business_id);

            return $draft;
        });
    }

    /** Super Admin only: ready-made HTML for this page, always shown inside a sandbox. */
    public function setCustomHtml(Page $page, string $html, User $actor): void
    {
        $path = "pages/{$page->business_id}/".Str::uuid().'.html';
        Storage::disk('local')->put($path, $html);

        DB::transaction(function () use ($page, $path, $actor, $html) {
            $draft = PageVersion::whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $draft->forceFill(['mode' => 'custom_html', 'custom_html_path' => $path, 'asset_root' => null, 'import_report' => app(\App\Services\Website\SiteImporter::class)->analyse($html, null) + ['kind' => 'html', 'files' => 1, 'bytes' => strlen($html), 'skipped' => []]])->save();
            $this->audit->log('page.custom_html_set', $draft, after: ['bytes' => strlen($html), 'sha256' => hash('sha256', $html)], actor: $actor, businessId: $page->business_id);
        });
    }

    public function useBuilder(Page $page, User $actor): void
    {
        $draft = PageVersion::findOrFail($page->draft_version_id);
        $draft->forceFill(['mode' => 'builder'])->save();
        $this->audit->log('page.builder_mode', $draft, actor: $actor, businessId: $page->business_id);
    }

    private function copy(PageVersion $from, Page $page, array $attributes): PageVersion
    {
        $version = new PageVersion;
        $version->forceFill(array_merge([
            'business_id' => $page->business_id, 'page_id' => $page->id, 'mode' => $from->mode,
            'settings' => $from->settings, 'custom_html_path' => $from->custom_html_path,
            'asset_root' => $from->asset_root, 'import_report' => $from->import_report,
        ], $attributes))->save();

        foreach ($from->links as $link) {
            $link->replicate()->forceFill(['page_version_id' => $version->id])->save();
        }

        return $version;
    }

    /** Logo and colours of the published page, for the customer and staff screens of the same business. */
    public function publishedBrand(\App\Models\Business $business): array
    {
        $settings = app(\App\Support\Tenancy\TenantContext::class)->forBusiness($business->id, function () use ($business) {
            $page = \App\Models\Page::where('business_id', $business->id)->first();

            return $page?->published_version_id ? (\App\Models\PageVersion::find($page->published_version_id)?->settings ?? []) : [];
        });

        return ['colors' => ($settings['colors'] ?? []) + self::DEFAULT_COLORS, 'logo' => $settings['logo'] ?? null];
    }
}
