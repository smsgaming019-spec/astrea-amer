<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\User;
use App\Rules\NotReservedSlug;
use App\Services\AccountService;
use App\Services\BusinessService;
use App\Services\EntitlementService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Super Admin: every business website (draft / live), searchable, and "+ Add New Website".
 * Adding a website = Step 1 of the editor: it creates the business, invites the owner through the
 * normal account flow (one-time setup link), makes the draft page and its NFC link and QR code,
 * then continues in the editor at Step 2.
 */
class WebsiteController extends Controller
{
    public function index(Request $request, TenantContext $tenant, EntitlementService $entitlements): View
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');

        $businesses = $tenant->asPlatform(function () use ($q) {
            return Business::query()
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name_en', 'like', "%{$q}%")->orWhere('name_ar', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%")
                    ->orWhereIn('id', User::where('email', 'like', "%{$q}%")->whereNotNull('business_id')->select('business_id'))))
                ->orderBy('name_en')->limit(200)->get();
        });

        $rows = $tenant->asPlatform(function () use ($businesses, $entitlements) {
            $pages = Page::whereIn('business_id', $businesses->pluck('id'))->get()->keyBy('business_id');
            $drafts = PageVersion::whereIn('id', $pages->pluck('draft_version_id')->merge($pages->pluck('published_version_id'))->filter())->get()->keyBy('id');
            $owners = User::whereIn('business_id', $businesses->pluck('id'))->where('role', Role::Owner)->orderBy('id')->get()->groupBy('business_id');

            return $businesses->map(function (Business $b) use ($pages, $drafts, $owners, $entitlements) {
                $page = $pages[$b->id] ?? null;
                $draft = $page ? ($drafts[$page->draft_version_id] ?? null) : null;

                return [
                    'business' => $b,
                    'owner' => $owners[$b->id][0] ?? null,
                    'plan' => $entitlements->currentPlan($b),
                    'live' => (bool) $page?->published_version_id,
                    'logo' => ($page ? ($drafts[$page->published_version_id] ?? $draft) : null)?->settings['logo'] ?? null,
                    'updated' => $draft?->updated_at ?? $page?->updated_at,
                    'design' => $draft?->mode === 'custom_html' ? ($draft->asset_root ? 'zip' : 'html') : 'generated',
                ];
            });
        });

        if (in_array($status, ['live', 'draft'], true)) {
            $rows = $rows->filter(fn ($r) => $status === 'live' ? $r['live'] : ! $r['live'])->values();
        }

        return view('admin.websites.index', ['rows' => $rows, 'q' => $q, 'status' => $status]);
    }

    public function create(): View
    {
        return view('admin.websites.create');
    }

    public function store(Request $request, BusinessService $businesses, AccountService $accounts): RedirectResponse
    {
        $request->merge(['slug' => strtolower(trim((string) $request->input('slug')))]);
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'slug' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', new NotReservedSlug, Rule::unique('businesses', 'slug')],
            'category' => ['nullable', 'string', 'max:60'],
            'default_locale' => ['required', Rule::in(['en', 'ar'])],
            'currency' => ['required', Rule::in(config('astrea.currencies'))],
            'contact_phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'maps_url' => ['nullable', 'string', 'max:500', 'url:https,http'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'owner_name' => ['nullable', 'required_with:owner_email', 'string', 'max:120'],
            'owner_email' => ['nullable', 'email:rfc', 'max:255', Rule::unique('users', 'email')],
            // The Super Admin sets the owner's password here (owner decision 2026-12-23): no setup link.
            'owner_password' => ['nullable', 'required_with:owner_email', 'string', \Illuminate\Validation\Rules\Password::defaults()],
        ]);
        $data['timezone'] = config('astrea.default_timezone');
        $owner = array_filter(['name' => $data['owner_name'] ?? null, 'email' => $data['owner_email'] ?? null, 'password' => $data['owner_password'] ?? null, 'locale' => $data['default_locale']]);
        unset($data['owner_name'], $data['owner_email'], $data['owner_password']);

        [$business, $setupUrl] = DB::transaction(function () use ($data, $owner, $businesses, $accounts, $request) {
            $business = $businesses->create($data, $request->user());
            $url = null;
            if (! empty($owner['email'])) {
                [, $url] = $accounts->createBusinessUser($business, Role::Owner, $owner, $request->user());
            }

            return [$business, $url];
        });

        return redirect()->to(route('admin.websites.edit', $business).'#step-2')
            ->with('success', __('website.created'))
            ->with('setup_url', $setupUrl);
    }
}
