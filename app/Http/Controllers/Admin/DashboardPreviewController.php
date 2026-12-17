<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AdminDashboardPreview;
use App\Models\AdminPreview;
use App\Models\Business;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Starts and ends the Super Admin's audited, read-only view of a business dashboard. */
class DashboardPreviewController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function start(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);

        $owner = AdminDashboardPreview::ownerOf($business->id);
        if (! $owner) {
            return back()->with('error', __('admin.dashboard_preview_no_owner'));
        }
        if (! $owner->canAccess()) {
            return back()->with('error', __('admin.dashboard_preview_inactive'));
        }

        // Close any other open dashboard preview of this Super Admin first.
        $open = AdminPreview::query()->find($request->session()->get(AdminDashboardPreview::SESSION_KEY.'.id'));
        AdminDashboardPreview::end($request, $open, $request->user(), 'replaced');

        $preview = AdminPreview::create([
            'admin_user_id' => $request->user()->id, 'business_id' => $business->id, 'kind' => 'dashboard',
            'reason' => $data['reason'], 'started_at' => now(),
        ]);
        $this->audit->log('admin.dashboard_preview_started', $business, after: [
            'preview_id' => $preview->id, 'reason' => $data['reason'], 'shown_as' => $owner->id,
        ], actor: $request->user(), businessId: $business->id);

        $request->session()->put(AdminDashboardPreview::SESSION_KEY, ['id' => $preview->id, 'business_id' => $business->id]);

        return redirect()->route('dashboard.home');
    }

    public function end(Request $request): RedirectResponse
    {
        $preview = AdminPreview::query()->find($request->session()->get(AdminDashboardPreview::SESSION_KEY.'.id'));
        AdminDashboardPreview::end($request, $preview, $request->user());

        return $preview
            ? redirect()->route('admin.businesses.show', $preview->business_id)->with('success', __('admin.dashboard_preview_closed'))
            : redirect()->route('admin.home');
    }
}
