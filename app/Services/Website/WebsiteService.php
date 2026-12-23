<?php

namespace App\Services\Website;

use App\Models\Business;
use App\Models\Page;
use App\Models\PageLink;
use App\Models\PageVersion;
use App\Models\Theme;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\EntitlementService;
use App\Services\PageService;
use App\Support\PlanCatalog;
use App\Support\Widgets;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The website editor's actions. Everything goes into the DRAFT; visitors see changes only after Publish.
 * Replacing the design (generate / upload) never touches business information, links, feature
 * switches or the live site.
 */
class WebsiteService
{
    public function __construct(
        private PageService $pages,
        private SiteImporter $importer,
        private EntitlementService $entitlements,
        private AuditLogger $audit,
        private DesignAutofill $autofill,
    ) {
    }

    /** Themes this business may generate from: the ASTREA base theme always, the others with the Themes feature. */
    public function themes(Business $business)
    {
        $all = Theme::where('is_active', true)->orderBy('id')->get();

        return $this->entitlements->isEnabled($business, 'themes') ? $all : $all->where('key', 'astrea-base')->values();
    }

    /**
     * Generate Website: a complete, editable draft built from the business's real details (name, description,
     * logo already uploaded, links). Existing links are kept; when there are none, they are made from the
     * business information (menu is added by the owner; WhatsApp and the map link come from Step 1).
     */
    public function generate(Business $business, Page $page, string $themeKey, User $actor): PageVersion
    {
        $theme = $this->themes($business)->firstWhere('key', $themeKey);
        if (! $theme) {
            throw ValidationException::withMessages(['theme' => __('website.design.theme_locked', ['plan' => __('plans.name.essential')])]);
        }

        return DB::transaction(function () use ($business, $page, $theme, $actor) {
            $draft = PageVersion::with('links')->whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $settings = $draft->settings ?? [];
            $settings = array_replace($settings, [
                'theme' => $theme->key,
                'colors' => array_map('strtolower', ($theme->tokens['colors'] ?? []) + PageService::DEFAULT_COLORS),
                'headline_en' => $settings['headline_en'] ?? null ?: $business->name_en,
                'headline_ar' => $settings['headline_ar'] ?? null ?: $business->name_ar,
                'intro_en' => $settings['intro_en'] ?? null ?: ($business->description_en ? mb_substr($business->description_en, 0, 280) : null),
                'intro_ar' => $settings['intro_ar'] ?? null ?: ($business->description_ar ? mb_substr($business->description_ar, 0, 280) : null),
            ]);
            if (! array_key_exists('widgets', $settings) && $draft->version_no === 0 && ! $page->published_version_id) {
                $settings['widgets'] = Widgets::allOff();
            }
            $draft->forceFill(['mode' => 'builder', 'settings' => $settings])->save();

            if ($draft->links->isEmpty()) {
                $links = [];
                if ($business->whatsapp) {
                    $links[] = ['type' => 'whatsapp', 'url' => 'https://wa.me/'.preg_replace('/\D/', '', $business->whatsapp)];
                }
                if ($business->maps_url) {
                    $links[] = ['type' => 'maps', 'url' => $business->maps_url];
                }
                if ($links) {
                    $this->pages->replaceLinks($page, $links, $actor);
                }
            }

            $this->audit->log('website.generated', $draft, after: ['theme' => $theme->key], actor: $actor, businessId: $business->id);

            return $draft;
        });
    }

    /** Upload HTML / Upload ZIP (Super Admin): a new design for the draft. Returns the upload report. */
    public function upload(Business $business, Page $page, UploadedFile $file, string $kind, User $actor): array
    {
        [$path, $root, $report] = $kind === 'zip'
            ? $this->importer->importZip($business->id, $file)
            : $this->importer->importHtml($business->id, $file);

        DB::transaction(function () use ($business, $page, $path, $root, $report, $actor) {
            $draft = PageVersion::whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $draft->forceFill(['mode' => 'custom_html', 'custom_html_path' => $path, 'asset_root' => $root, 'import_report' => $report])->save();
            $this->audit->log('website.design_uploaded', $draft, after: [
                'kind' => $report['kind'], 'files' => $report['files'], 'bytes' => $report['bytes'],
                'sha256' => hash('sha256', (string) \Illuminate\Support\Facades\Storage::disk('local')->get($path)),
                'slots' => $report['slots'], 'missing' => count($report['missing']),
            ], actor: $actor, businessId: $business->id);
        });

        // Fill the empty fields (links, phone, email, logo…) from what the owner wrote into the design.
        $entryDir = $root ? trim(dirname(substr($path, strlen($root) + 1)), './') : '';
        $found = $this->autofill->extract((string) \Illuminate\Support\Facades\Storage::disk('local')->get($path), $root, $entryDir === '' ? '' : $entryDir.'/');
        $report['autofill'] = $this->autofill->apply($business, $page, $found, $actor);
        PageVersion::whereKey($page->draft_version_id)->update(['import_report' => json_encode($report)]);

        return $report;
    }

    /**
     * Feature switches and positions. Switching ON needs the plan (checked here on the server, not only in
     * the page); switching OFF is always allowed and never deletes the feature's own content.
     */
    public function saveWidgets(Business $business, Page $page, array $input, User $actor): array
    {
        return DB::transaction(function () use ($business, $page, $input, $actor) {
            $draft = PageVersion::whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $state = Widgets::state($draft->settings ?? []);
            $before = $state;

            foreach (Widgets::ALL as $key => $w) {
                if (! array_key_exists($key, $input)) {
                    continue;
                }
                $row = (array) $input[$key];
                if (array_key_exists('on', $row)) {
                    $on = filter_var($row['on'], FILTER_VALIDATE_BOOLEAN);
                    if ($on && ! $this->entitlements->isEnabled($business, $w['feature'])) {
                        throw ValidationException::withMessages(["widgets.$key" => __('website.features.needs_plan', ['plan' => __('plans.name.'.(PlanCatalog::minimumPlanFor($w['feature']) ?? 'premium'))])]);
                    }
                    $state[$key]['on'] = $on;
                }
                if (isset($row['position'])) {
                    if (! in_array($row['position'], Widgets::POSITIONS, true)) {
                        throw ValidationException::withMessages(["widgets.$key" => __('website.features.bad_position')]);
                    }
                    if ($state[$key]['position'] !== $row['position']) {
                        $state[$key]['position'] = $row['position'];
                        $state[$key]['order'] = max(array_column($state, 'order')) + 1; // last in its new place
                    }
                }
                if (in_array($row['move'] ?? null, ['up', 'down'], true)) {
                    $allowed = array_keys(array_filter(Widgets::ALL, fn ($x) => $this->entitlements->isEnabled($business, $x['feature'])));
                    $state = Widgets::move($state, $key, $row['move'] === 'up' ? -1 : 1, $allowed);
                }
            }

            $draft->forceFill(['settings' => array_replace($draft->settings ?? [], ['widgets' => $state])])->save();
            if ($before !== $state) {
                $this->audit->log('website.features_updated', $draft, before: ['widgets' => $before], after: ['widgets' => $state], actor: $actor, businessId: $business->id);
            }

            return $state;
        });
    }

    /** Links Manager: links (order, labels, icons, visibility) and which design button each link drives. */
    public function saveLinks(Business $business, Page $page, array $links, array $bindings, User $actor): void
    {
        DB::transaction(function () use ($business, $page, $links, $bindings, $actor) {
            $this->pages->replaceLinks($page, $links, $actor);
            $draft = PageVersion::whereKey($page->draft_version_id)->lockForUpdate()->firstOrFail();
            $clean = [];
            foreach ($bindings as $name => $type) {
                if (preg_match('/^[a-z0-9_-]{1,40}$/', (string) $name) && (in_array($type, PageLink::TYPES, true) || $type === '')) {
                    $clean[strtolower($name)] = $type;
                }
            }
            $draft->forceFill(['settings' => array_replace($draft->settings ?? [], ['bindings' => $clean])])->save();
            $this->audit->log('website.bindings_updated', $draft, after: ['bindings' => $clean], actor: $actor, businessId: $business->id);
        });
    }
}
