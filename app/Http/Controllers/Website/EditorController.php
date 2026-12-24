<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Concerns\SendsQrImage;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Offer;
use App\Models\PageLink;
use App\Models\PageVersion;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BusinessService;
use App\Services\EntitlementService;
use App\Services\Marketing\MarketingService;
use App\Services\Loyalty\Ntag424Verifier;
use App\Services\MediaService;
use App\Services\PageService;
use App\Services\Tracking\CardService;
use App\Services\Website\SiteRenderer;
use App\Services\Website\WebsiteService;
use App\Support\Contrast;
use App\Support\Tenancy\TenantContext;
use App\Support\Widgets;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * ONE website editor for both paths:
 * - Super Admin: /admin/websites/{business}/… (any business; opening it is audited);
 * - Owner / staff with page.edit: /dashboard/website/… (their own business only; the tenant scope applies).
 *
 * Three steps: 1 Business information · 2 Design & links · 3 Plan features. Each save answers JSON to the
 * editor's script (no page reload) and a normal redirect without JavaScript. Everything goes into the draft;
 * the live website changes only on Publish.
 */
class EditorController extends Controller
{
    use ResolvesWebsite;
    use SendsQrImage;

    public function __construct(
        private PageService $pages,
        private WebsiteService $websites,
        private CardService $cards,
        private TenantContext $tenant,
        private AuditLogger $audit,
    ) {
    }

    public function edit(Request $request, EntitlementService $entitlements, SiteRenderer $renderer): View
    {
        [$business, $admin] = $this->context($request);
        if ($admin) {
            $this->audit->log('website.editor_opened', $business, actor: $request->user(), businessId: $business->id);
        }

        return $this->tenant->forBusiness($business->id, function () use ($request, $business, $admin, $entitlements, $renderer) {
            $page = $this->pages->ensure($business, $request->user());
            $draft = PageVersion::with('links')->find($page->draft_version_id);
            $published = $page->published_version_id ? PageVersion::find($page->published_version_id) : null;
            $plan = $entitlements->currentPlan($business);

            $cardLinks = $this->cards->ensureBusinessCardLinks($business);

            return view('website.editor', [
                'business' => $business,
                'admin' => $admin,
                'page' => $page,
                'draft' => $draft,
                'published' => $published,
                'unpublished' => $this->hasUnpublishedChanges($page),
                'plan' => $plan,
                'planSub' => $plan ? Subscription::where('bundle_id', $plan->id)->whereIn('status', ['active', 'grace'])->latest('id')->first() : null,
                'pending' => \App\Models\ActivationRequest::where('status', 'pending')->latest('id')->first(),
                'widgets' => $renderer->widgets($business, $draft->settings ?? [], true),
                'themes' => $this->websites->themes($business),
                'siteLinks' => $this->cards->ensureWebsiteLinks($business),
                'cardLinks' => $cardLinks,
                'cardCounts' => $this->cards->businessCardCounts($business, $cardLinks),
                'ntag424' => app(Ntag424Verifier::class)->ensureLink($business),
                'ntag424Chips' => \App\Models\Ntag424Chip::get(),
                'ntag424On' => $entitlements->isEnabled($business, 'loyalty_card'),
                'counts' => $this->cards->sourceCounts($business),
                'owners' => User::where('business_id', $business->id)->where('role', \App\Enums\Role::Owner)->get(),
                'offers' => $entitlements->isEnabled($business, 'offers') ? Offer::with('media')->orderBy('sort')->orderBy('id')->get() : collect(),
                'canInfo' => $admin || $request->user()->isOwner(),
                'canUpload' => $admin,
                'r' => fn (string $name, array $params = []) => $this->route($business, $admin, $name, $params),
            ]);
        });
    }

    /** Super Admin only: the secret keys and settings for programming this business's NTAG 424 chips. Audited, never cached. */
    public function ntag424(Request $request, Ntag424Verifier $verifier): Response
    {
        [$business, $admin] = $this->context($request);
        abort_unless($admin, 403);
        $link = $verifier->ensureLink($business);
        $this->audit->log('loyalty.ntag424_keys_viewed', $business, actor: $request->user(), businessId: $business->id);
        $at = Ntag424Verifier::offsets($link->template());

        return response()->view('website.ntag424', [
            'business' => $business,
            'local' => ! str_starts_with($link->url(), 'https://'),
            'rows' => [
                'template' => $link->template(),
                'data_offset' => $at['data'], 'mac_offset' => $at['mac'], 'mac_input' => $at['mac'],
                'key_master' => $link->keys['master'], 'key_meta' => $link->keys['meta'], 'key_file' => $link->keys['file'],
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    /** The draft exactly as visitors would see it after publishing (editor-only placeholders included). */
    public function preview(Request $request): Response
    {
        [$business] = $this->context($request);

        return $this->tenant->forBusiness($business->id, function () use ($request, $business) {
            $draft = $this->pages->ensure($business, $request->user())->draft()->with('links')->first();

            return response()->view('public.page', [
                'business' => $business,
                'version' => $draft,
                'preview' => true,
                'embedUrl' => $draft->mode === 'custom_html' ? \App\Http\Controllers\SiteFileController::draftUrl($draft) : null,
            ])->header('Cache-Control', 'no-store');
        });
    }

    /** Step 1 — Business information. The slug is Super Admin-only; the time zone is always Lebanon (config astrea.default_timezone). */
    public function info(Request $request, BusinessService $businesses): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        abort_unless($admin || $request->user()->isOwner(), 403);

        $rules = [
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:60'],
            'contact_phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'maps_url' => ['nullable', 'string', 'max:500', 'url:https,http'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'default_locale' => ['required', Rule::in(['en', 'ar'])],
        ];
        if ($admin) {
            $request->merge(['slug' => strtolower(trim((string) $request->input('slug', $business->slug)))]);
            $rules += [
                'slug' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', new \App\Rules\NotReservedSlug, Rule::unique('businesses', 'slug')->ignore($business->id)]
            ];
        }
        $data = $request->validate($rules);
        $businesses->update($business, $data, $request->user());

        return $this->done($request, $business, $admin, __('website.saved'), 1, ['url' => route('page.show', $business->fresh()->slug)]);
    }

    /** Logo for the website (Step 1). Re-encoded by the media service; the original file is never served. */
    public function logo(Request $request, MediaService $media): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp']]);

        return $this->tenant->forBusiness($business->id, function () use ($request, $business, $admin, $media) {
            $stored = $media->store($business, $request->file('file'), 'logo', $request->user());
            $this->pages->updateDraft($this->pages->ensure($business, $request->user()), ['logo' => $stored->uuid], $request->user());

            return $this->done($request, $business, $admin, __('website.logo_saved'), 1, ['logo' => route('media.show', $stored->uuid)]);
        });
    }

    /** Step 2 — headline, intro and colours of a generated (built-in) design. Text must stay readable. */
    public function look(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        $data = $request->validate([
            'headline_en' => ['required', 'string', 'max:80'],
            'headline_ar' => ['nullable', 'string', 'max:80'],
            'intro_en' => ['nullable', 'string', 'max:280'],
            'intro_ar' => ['nullable', 'string', 'max:280'],
            'colors.background' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors.text' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors.accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'show_contact' => ['boolean'],
        ]);
        $colors = array_map('strtolower', $data['colors']);
        if (Contrast::ratio($colors['text'], $colors['background']) < 4.5) {
            throw ValidationException::withMessages(['colors.text' => __('page.contrast_text')]);
        }
        if (Contrast::ratio($colors['accent'], $colors['background']) < 3) {
            throw ValidationException::withMessages(['colors.accent' => __('page.contrast_accent')]);
        }

        $this->tenant->forBusiness($business->id, fn () => $this->pages->updateDraft($this->pages->ensure($business, $request->user()), [
            'headline_en' => $data['headline_en'], 'headline_ar' => $data['headline_ar'] ?? null,
            'intro_en' => $data['intro_en'] ?? null, 'intro_ar' => $data['intro_ar'] ?? null,
            'colors' => $colors, 'show_contact' => (bool) ($data['show_contact'] ?? false),
        ], $request->user()));

        return $this->done($request, $business, $admin, __('website.saved'), 2);
    }

    /** Step 2 — Generate Website from a theme and the business's real details. */
    public function generate(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        $data = $request->validate(['theme' => ['required', 'string', 'max:50']]);

        $this->tenant->forBusiness($business->id, fn () => $this->websites->generate($business, $this->pages->ensure($business, $request->user()), $data['theme'], $request->user()));

        return $this->done($request, $business, $admin, __('website.design.generated'), 2, ['reload' => true]);
    }

    /** Step 2 — Upload HTML / Upload ZIP. Super Admin only; the design only ever runs in the sandbox. */
    public function upload(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        abort_unless($admin, 403);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['html', 'zip'])],
            'file' => ['required', 'file', $request->input('kind') === 'zip' ? 'max:25600' : 'max:2048'],
        ]);

        $report = $this->tenant->forBusiness($business->id, fn () => $this->websites->upload($business, $this->pages->ensure($business, $request->user()), $request->file('file'), $data['kind'], $request->user()));

        return $this->done($request, $business, $admin, __('website.design.uploaded', ['n' => $report['files']]), 2, ['reload' => true]);
    }

    /** Step 2 — Links Manager: order, labels, icons, visibility and button bindings. */
    public function links(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        // Rows left completely empty are ignored.
        $rows = array_values(array_filter((array) $request->input('links', []), fn ($r) => is_array($r) && filled($r['url'] ?? null)));
        $request->merge(['links' => $rows]);
        $data = $request->validate([
            'links' => ['array', 'max:16'],
            'links.*.type' => ['required', Rule::in(PageLink::TYPES)],
            'links.*.url' => ['required', 'string', 'max:500', 'url:https,http'],
            'links.*.label_en' => ['nullable', 'string', 'max:60'],
            'links.*.label_ar' => ['nullable', 'string', 'max:60'],
            'links.*.note_en' => ['nullable', 'string', 'max:80'],
            'links.*.note_ar' => ['nullable', 'string', 'max:80'],
            'links.*.icon' => ['nullable', Rule::in(PageLink::ICONS)],
            'links.*.is_visible' => ['boolean'],
            'bindings' => ['array', 'max:40'],
            'bindings.*' => ['nullable', 'string', 'max:40'],
        ], ['links.*.url.url' => __('page.link_url_invalid')]);

        $this->tenant->forBusiness($business->id, fn () => $this->websites->saveLinks($business, $this->pages->ensure($business, $request->user()), $data['links'] ?? [], array_map(fn ($v) => (string) $v, $data['bindings'] ?? []), $request->user()));

        return $this->done($request, $business, $admin, __('website.saved'), 2);
    }

    /** Step 1 — weekly opening hours. Business information, so visitors see the change right away. */
    public function hours(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        abort_unless($admin || $request->user()->isOwner(), 403);
        $data = $request->validate([
            'hours' => ['array', 'max:7'],
            'hours.*.open' => ['boolean'],
            'hours.*.from' => ['nullable', 'date_format:H:i', 'required_if:hours.*.open,1'],
            'hours.*.to' => ['nullable', 'date_format:H:i', 'required_if:hours.*.open,1'],
        ]);
        $hours = [];
        foreach (\App\Support\OpeningHours::DAYS as $day) {
            $row = $data['hours'][$day] ?? [];
            if ($row['open'] ?? false) {
                $hours[$day] = [$row['from'], $row['to']];
            }
        }
        $before = $business->opening_hours;
        $business->forceFill(['opening_hours' => $hours ?: null])->save();
        $this->audit->log('website.hours_updated', $business, ['opening_hours' => $before], ['opening_hours' => $hours], $request->user(), $business->id);

        return $this->done($request, $business, $admin, __('website.hours.saved'), 1);
    }

    /** Step 3 — feature switches and positions (plan checked on the server). */
    public function widgets(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        $request->validate(['widgets' => ['required', 'array']]);

        $state = $this->tenant->forBusiness($business->id, fn () => $this->websites->saveWidgets($business, $this->pages->ensure($business, $request->user()), (array) $request->input('widgets'), $request->user()));
        $changed = array_key_first((array) $request->input('widgets'));

        $moved = $changed && isset($request->input('widgets')[$changed]['move']);

        return $this->done($request, $business, $admin, __('website.saved'), 3, ['state' => $state] + ($moved ? ['reload' => true] : []) + [ 'focus' => $changed && ($state[$changed]['on'] ?? false) ? 'astrea-w-'.$changed : null]);
    }

    /** Step 3 — "Add first offer" from the Offer Slider panel. Same rules as the offers screen. */
    public function offer(Request $request, MarketingService $marketing, MediaService $media, EntitlementService $entitlements): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        abort_unless($entitlements->isEnabled($business, 'offers'), 403);
        abort_unless($admin || $request->user()->hasBusinessPermission('offers.manage'), 403);
        $data = $request->validate([
            'name_en' => ['nullable', 'string', 'max:80', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:80'],
            'old_price' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'gt:new_price'],
            'new_price' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_with:old_price'],
            'image' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
        ], ['old_price.gt' => __('marketing.old_price_higher')]);

        $this->tenant->forBusiness($business->id, function () use ($request, $business, $data, $marketing, $media) {
            if ($request->hasFile('image')) {
                $data['media_id'] = $media->store($business, $request->file('image'), 'offer', $request->user())->id;
            }
            unset($data['image']);
            $marketing->saveOffer($business, null, $data + ['is_active' => true, 'sort' => Offer::count()], $request->user());
        });

        return $this->done($request, $business, $admin, __('website.features.offer_added'), 3, ['focus' => 'astrea-w-offers', 'reload' => true]);
    }

    public function publish(Request $request): JsonResponse|RedirectResponse
    {
        [$business, $admin] = $this->context($request);
        $version = $this->tenant->forBusiness($business->id, fn () => $this->pages->publish($this->pages->ensure($business, $request->user()), $request->user()));
        // The page reloads after publishing: show the main link (for the NFC card) as the next thing to do.
        $request->session()->flash('just_published', true);

        return $this->done($request, $business, $admin, __('page.published', ['n' => $version->version_no]), 0, ['live' => route('page.show', $business->slug), 'reload' => true]);
    }

    /** Test destination: where the NFC link / QR code leads right now. Nothing is counted. */
    public function test(Request $request): RedirectResponse
    {
        // Read by name: on admin URLs the first route value is {business}, so a positional argument would get it.
        $kind = (string) $request->route('kind');
        abort_unless(in_array($kind, ['nfc', 'qr'], true), 404);
        [$business] = $this->context($request);

        return redirect()->away($this->cards->destination($business, $kind));
    }

    /** The website QR code as a high-resolution PNG or SVG (made on our server). */
    public function qr(Request $request): Response
    {
        $format = (string) $request->route('format');
        abort_unless(in_array($format, ['png', 'svg'], true), 404);
        [$business] = $this->context($request);
        $qr = $this->cards->ensureWebsiteLinks($business)['qr'];

        return $this->qrDownload($qr->url(), $format, 'qr-'.$business->slug);
    }

    private function done(Request $request, Business $business, bool $admin, string $message, int $step, array $extra = []): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'saved_at' => now($business->timezone ?: config('app.timezone'))->format('H:i')] + $extra);
        }

        return redirect()->to($this->route($business, $admin, 'edit').($step ? '#step-'.$step : ''))->with('success', $message);
    }

    private function hasUnpublishedChanges($page): bool
    {
        if (! $page->published_version_id) {
            return true;
        }
        $draft = PageVersion::with('links')->find($page->draft_version_id);
        $live = PageVersion::with('links')->find($page->published_version_id);
        $shape = fn (PageVersion $v) => [$v->settings, $v->mode, $v->custom_html_path, $v->links->map->only(['type', 'url', 'label_en', 'label_ar', 'note_en', 'note_ar', 'icon', 'is_visible', 'sort'])->values()->all()];

        return $shape($draft) != $shape($live);
    }
}
