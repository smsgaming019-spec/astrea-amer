<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicPageController;
use App\Models\AdminPreview;
use App\Models\Business;
use App\Models\PageVersion;
use App\Services\AuditLogger;
use App\Services\PageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Super Admin: a business's page — status, ready-made HTML (always sandboxed), publish,
 * and an audited preview of the draft.
 */
class BusinessPageController extends Controller
{
    public function __construct(private PageService $pages, private AuditLogger $audit)
    {
    }

    public function show(Business $business): View
    {
        $page = $this->pages->ensure($business, request()->user());

        return view('admin.businesses.page', [
            'business' => $business,
            'page' => $page,
            'draft' => PageVersion::with('links')->find($page->draft_version_id),
            'published' => $page->published_version_id ? PageVersion::find($page->published_version_id) : null,
            'versions' => PageVersion::where('page_id', $page->id)->where('status', '!=', 'draft')->orderByDesc('version_no')->limit(10)->get(),
            'previews' => AdminPreview::where('business_id', $business->id)->latest('started_at')->limit(5)->get(),
        ]);
    }

    public function customHtml(Request $request, Business $business): RedirectResponse
    {
        $request->validate([
            'html' => ['nullable', 'required_without:file', 'string', 'max:500000'],
            'file' => ['nullable', 'required_without:html', 'file', 'max:500', 'mimetypes:text/html,text/plain'],
        ]);

        $html = $request->hasFile('file') ? (string) file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('html');
        abort_if(trim($html) === '', 422);

        $this->pages->setCustomHtml($this->pages->ensure($business, $request->user()), $html, $request->user());

        return back()->with('success', __('admin.page_html_saved'));
    }

    public function useBuilder(Request $request, Business $business): RedirectResponse
    {
        $this->pages->useBuilder($this->pages->ensure($business, $request->user()), $request->user());

        return back()->with('success', __('admin.page_builder_restored'));
    }

    public function publish(Request $request, Business $business): RedirectResponse
    {
        $version = $this->pages->publish($this->pages->ensure($business, $request->user()), $request->user());

        return back()->with('success', __('page.published', ['n' => $version->version_no]));
    }

    /** Every preview is recorded (who, which business, why, when) before anything is shown. */
    public function startPreview(Request $request, Business $business): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);

        $preview = AdminPreview::create([
            'admin_user_id' => $request->user()->id, 'business_id' => $business->id,
            'kind' => 'page', 'reason' => $data['reason'], 'started_at' => now(),
        ]);
        $this->audit->log('admin.preview_started', $business, after: ['preview_id' => $preview->id, 'reason' => $data['reason']], actor: $request->user(), businessId: $business->id);

        return redirect()->route('admin.businesses.page.preview', [$business, $preview]);
    }

    public function preview(Request $request, Business $business, AdminPreview $preview): Response
    {
        abort_unless($preview->business_id === $business->id && $preview->admin_user_id === $request->user()->id && $preview->kind === 'page', 403);
        abort_if($preview->ended_at !== null || $preview->started_at->lt(now()->subMinutes(30)), 403, __('admin.preview_expired'));

        $page = $this->pages->ensure($business, $request->user());
        $draft = PageVersion::with('links')->find($page->draft_version_id);

        return response()->view('public.page', [
            'business' => $business,
            'version' => $draft,
            'preview' => true,
            'embedUrl' => $draft->mode === 'custom_html' ? PublicPageController::draftEmbedUrl($draft) : null,
        ]);
    }
}
