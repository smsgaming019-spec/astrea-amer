<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\CampaignItem;
use App\Models\Event;
use App\Models\EventOffer;
use App\Models\Offer;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\Theme;
use App\Services\EntitlementService;
use App\Services\Marketing\MarketingService;
use App\Services\MediaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bundle Two in the owner dashboard: offers, events, campaigns. Feature locks and permissions are enforced by
 * route middleware; tenant scope keeps every query and route binding inside the signed-in business.
 */
class MarketingController extends Controller
{
    private const DATE = 'date_format:'.MarketingService::INPUT_FORMAT;

    public function __construct(private MarketingService $marketing, private EntitlementService $entitlements)
    {
    }

    /* ───────────── Offers ───────────── */

    public function offers(Request $request): View
    {
        $business = $this->business($request);

        return view('dashboard.marketing.offers', [
            'business' => $business,
            'offers' => Offer::with('media')->orderBy('sort')->orderBy('id')->get(),
            'controlled' => $this->controlled('offer'),
        ]);
    }

    public function offerForm(Request $request, ?Offer $offer = null): View
    {
        return view('dashboard.marketing.offer-form', ['business' => $this->business($request), 'offer' => $offer ?? (new Offer)->forceFill(['is_active' => true]), 'menuItems' => $this->menuItems($this->business($request)), 'controlled' => $offer ? ($this->controlled('offer')[$offer->id] ?? null) : null]);
    }

    public function saveOffer(Request $request, MediaService $media, ?Offer $offer = null): RedirectResponse
    {
        $business = $this->business($request);
        $data = $request->validate([
            'name_en' => ['nullable', 'string', 'max:80', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:80'],
            'description_en' => ['nullable', 'string', 'max:200'],
            'description_ar' => ['nullable', 'string', 'max:200'],
            'old_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'new_price' => ['nullable', 'numeric', 'min:0', 'max:9999999', 'required_with:old_price'],
            'link_url' => ['nullable', 'string', 'max:500', 'url:https,http'],
            'menu_item_id' => ['nullable', 'integer'],
            'starts_at' => ['nullable', self::DATE],
            'ends_at' => ['nullable', self::DATE, 'after:starts_at'],
            'is_active' => ['boolean'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
            'remove_image' => ['boolean'],
        ]);
        if (isset($data['old_price'], $data['new_price']) && (float) $data['old_price'] <= (float) $data['new_price']) {
            return back()->withInput()->withErrors(['old_price' => __('marketing.old_price_higher')]);
        }

        $old = $offer?->media;
        if ($request->hasFile('image')) {
            $data['media_id'] = $media->store($business, $request->file('image'), 'offer', $request->user())->id;
        } elseif ($request->boolean('remove_image')) {
            $data['media_id'] = null;
        }
        $saved = $this->marketing->saveOffer($business, $offer, $data, $request->user());
        if ($old && $old->id !== $saved->media_id) {
            $media->discard($old, $request->user());
        }

        return redirect()->route('dashboard.marketing.offers')->with('success', __('marketing.offer_saved'));
    }

    public function offerAction(Request $request, Offer $offer, string $action): RedirectResponse
    {
        $this->marketing->offerAction($this->business($request), $offer, $action, $request->user());

        return redirect()->route('dashboard.marketing.offers')->with('success', __('marketing.offer_'.$action.'_done'));
    }

    public function moveOffer(Request $request, Offer $offer, string $direction): RedirectResponse
    {
        $this->marketing->moveOffer($this->business($request), $offer, $direction === 'up' ? -1 : 1, $request->user());

        return redirect()->to(route('dashboard.marketing.offers').'#offer-'.$offer->id);
    }

    public function deleteOffer(Request $request, Offer $offer, MediaService $media): RedirectResponse
    {
        $image = $offer->media;
        $this->marketing->deleteOffer($this->business($request), $offer, $request->user());
        if ($image) {
            $media->discard($image, $request->user());
        }

        return redirect()->route('dashboard.marketing.offers')->with('success', __('marketing.offer_deleted'));
    }

    /** Menu products for the "Menu product" choice, when the plan includes the menu. */
    private function menuItems(Business $business): \Illuminate\Support\Collection
    {
        return $this->entitlements->isEnabled($business, 'menu') ? \App\Models\MenuItem::orderBy('menu_category_id')->orderBy('sort')->get() : collect();
    }

    /* ───────────── Events ───────────── */

    public function events(Request $request): View
    {
        return view('dashboard.marketing.events', [
            'business' => $this->business($request),
            'events' => Event::withCount('items')->orderByDesc('starts_at')->get(),
            'controlled' => $this->controlled('event'),
        ]);
    }

    public function eventForm(Request $request, ?Event $event = null): View
    {
        $business = $this->business($request);
        $event ??= (new Event)->forceFill(['type' => 'happy_hour', 'status' => 'active']);

        return view('dashboard.marketing.event-form', [
            'business' => $business,
            'event' => $event,
            'items' => $event->exists ? $event->items()->get() : collect(),
            'offers' => Offer::orderBy('sort')->get(),
            'menuItems' => $this->menuItems($business),
            'themes' => $this->themes($business),
            'controlled' => $event->exists ? ($this->controlled('event')[$event->id] ?? null) : null,
        ]);
    }

    public function saveEvent(Request $request, ?Event $event = null): RedirectResponse
    {
        $business = $this->business($request);
        if ($request->filled('repeat_mode')) { // the form's one choice: none, daily, weekly or monthly
            $mode = $request->input('repeat_mode');
            $request->merge(['repeat' => $mode === 'none' ? 0 : 1] + match ($mode) {
                'daily' => ['repeat_days' => range(1, 7), 'repeat_month_days' => []],
                'monthly' => ['repeat_days' => []],
                default => ['repeat_month_days' => []],
            });
        }
        $monthly = $request->input('repeat_mode') === 'monthly';
        $data = $request->validate([
            'name_en' => ['nullable', 'string', 'max:80', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:80'],
            'type' => ['required', Rule::in(Event::TYPES)],
            'starts_at' => ['required', self::DATE],
            'ends_at' => ['required', self::DATE, 'after:starts_at'],
            'theme_id' => ['nullable', 'integer'],
            'banner_en' => ['nullable', 'string', 'max:160'],
            'banner_ar' => ['nullable', 'string', 'max:160'],
            'is_active' => ['boolean'],
            'repeat' => ['boolean'],
            'repeat_mode' => ['nullable', Rule::in(['none', 'daily', 'weekly', 'monthly'])],
            'repeat_days' => ['array', 'max:7', Rule::requiredIf($request->boolean('repeat') && ! $monthly)],
            'repeat_month_days' => ['array', 'max:31', Rule::requiredIf($monthly)],
            'repeat_month_days.*' => ['integer', 'between:1,31'],
            'repeat_days.*' => ['integer', 'between:1,7'],
            'daily_start' => ['nullable', 'date_format:H:i', 'required_if:repeat,1'],
            'daily_end' => ['nullable', 'date_format:H:i', 'required_if:repeat,1', 'different:daily_start'],
            'items' => ['array', 'max:'.Event::MAX_ITEMS],
            'items.*.kind' => ['required', Rule::in(EventOffer::KINDS)],
            'items.*.offer_id' => ['nullable', 'integer'],
            'items.*.menu_item_id' => ['nullable', 'integer'],
            'items.*.value' => ['nullable', 'string', 'max:40'],
            'items.*.description_en' => ['nullable', 'string', 'max:120'],
            'items.*.description_ar' => ['nullable', 'string', 'max:120'],
        ]);
        $data['theme_id'] = $this->allowedTheme($business, $data['theme_id'] ?? null);
        $items = array_filter($data['items'] ?? [], fn ($r) => filled($r['value'] ?? null) || filled($r['description_en'] ?? null) || filled($r['description_ar'] ?? null) || filled($r['offer_id'] ?? null) || filled($r['menu_item_id'] ?? null));

        $this->marketing->saveEvent($business, $event, $data, $items, $request->user());

        return redirect()->route('dashboard.marketing.events')->with('success', __('marketing.event_saved'));
    }

    public function deleteEvent(Request $request, Event $event): RedirectResponse
    {
        $this->marketing->deleteEvent($this->business($request), $event, $request->user());

        return redirect()->route('dashboard.marketing.events')->with('success', __('marketing.event_deleted'));
    }

    /* ───────────── Campaigns ───────────── */

    public function campaigns(Request $request): View
    {
        return view('dashboard.marketing.campaigns', [
            'business' => $this->business($request),
            'campaigns' => Campaign::with('items', 'theme')->orderByDesc('starts_at')->get(),
        ]);
    }

    public function campaignForm(Request $request, ?Campaign $campaign = null): View
    {
        $business = $this->business($request);
        $features = fn (string $f) => $this->entitlements->isEnabled($business, $f);

        $results = $campaign && $campaign->activated_at ? app(\App\Services\Tracking\AnalyticsService::class)->campaign($business, $campaign) : null;
        $history = $campaign ? \App\Models\AuditLog::where('business_id', $business->id)->where('subject_type', $campaign->getMorphClass())->where('subject_id', $campaign->id)->latest('id')->limit(20)->get() : collect();

        return view('dashboard.marketing.campaign-form', [
            'results' => $results,
            'history' => $history,
            'actors' => \App\Models\User::whereIn('id', $history->pluck('actor_user_id')->filter()->unique())->pluck('name', 'id'),
            'business' => $business,
            'campaign' => $campaign?->load('items') ?? (new Campaign)->forceFill(['status' => 'draft']),
            'offers' => $features('offers') ? Offer::orderBy('sort')->get() : collect(),
            'events' => $features('events') ? Event::orderByDesc('starts_at')->get() : collect(),
            'themes' => $this->themes($business),
        ]);
    }

    public function saveCampaign(Request $request, ?Campaign $campaign = null): RedirectResponse
    {
        $business = $this->business($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'kind' => ['nullable', Rule::in(Campaign::KINDS)],
            'starts_at' => ['required', self::DATE],
            'ends_at' => ['required', self::DATE, 'after:starts_at'],
            'theme_id' => ['nullable', 'integer'],
            'offers' => ['array'],
            'offers.*' => ['integer'],
            'events' => ['array'],
            'events.*' => ['integer'],
        ]);
        $data['theme_id'] = $this->allowedTheme($business, $data['theme_id'] ?? null);
        // Items of a locked feature cannot be added.
        if (! $this->entitlements->isEnabled($business, 'offers')) {
            $data['offers'] = [];
        }
        if (! $this->entitlements->isEnabled($business, 'events')) {
            $data['events'] = [];
        }
        $saved = $this->marketing->saveCampaign($business, $campaign, $data, $request->user());

        return redirect()->route('dashboard.marketing.campaigns.edit', $saved)->with('success', __('marketing.campaign_saved'));
    }

    public function campaignAction(Request $request, Campaign $campaign, string $action): RedirectResponse
    {
        abort_unless(in_array($action, ['activate', 'pause', 'resume', 'cancel'], true), 404);
        $this->marketing->transition($this->business($request), $campaign, $action, $request->user());

        return back()->with('success', __('marketing.campaign_done.'.$action));
    }

    public function deleteCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->marketing->deleteCampaign($this->business($request), $campaign, $request->user());

        return redirect()->route('dashboard.marketing.campaigns')->with('success', __('marketing.campaign_deleted'));
    }

    /** The published page (or the draft, before the first publish) as it will look while this campaign is live. */
    public function preview(Request $request, Campaign $campaign): Response
    {
        $business = $this->business($request);
        $page = Page::where('business_id', $business->id)->first();
        abort_unless($page, 404);
        $version = PageVersion::with('links')->find($page->published_version_id ?: $page->draft_version_id);
        abort_unless($version, 404);

        return response()->view('public.page', [
            'business' => $business,
            'version' => $version,
            'preview' => true,
            'embedUrl' => null,
            'previewCampaign' => $campaign->load('items', 'theme'),
        ]);
    }

    /* ───────────── Helpers ───────────── */

    private function business(Request $request): Business
    {
        return $request->user()->business()->first();
    }

    /** Themes are only selectable with the Themes feature. */
    private function themes(Business $business)
    {
        return $this->entitlements->isEnabled($business, 'themes') ? Theme::where('is_active', true)->orderBy('id')->get() : collect();
    }

    private function allowedTheme(Business $business, mixed $id): ?int
    {
        if (! $id || ! $this->entitlements->isEnabled($business, 'themes')) {
            return null;
        }

        return Theme::where('is_active', true)->whereKey((int) $id)->value('id');
    }

    /** item id → names of the campaigns that control it. */
    private function controlled(string $type): array
    {
        return CampaignItem::with('campaign')->where('item_type', $type)->get()
            ->groupBy('item_id')->map(fn ($rows) => $rows->pluck('campaign.name')->filter()->join(', '))->all();
    }
}
