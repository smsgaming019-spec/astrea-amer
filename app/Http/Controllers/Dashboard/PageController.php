<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PublicPageController;
use App\Models\PageLink;
use App\Models\PageVersion;
use App\Services\MediaService;
use App\Services\PageService;
use App\Support\Contrast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The owner's page editor. Every change goes to the draft; visitors see nothing until "Publish".
 * Requires the page.edit permission (owners always have it).
 */
class PageController extends Controller
{
    public function __construct(private PageService $pages)
    {
    }

    public function edit(Request $request): View
    {
        $business = $request->user()->business()->first();
        $page = $this->pages->ensure($business, $request->user());
        $draft = $page->draft()->with('links')->first();

        return view('dashboard.page.edit', [
            'business' => $business,
            'page' => $page,
            'draft' => $draft,
            'published' => $page->published_version_id ? PageVersion::find($page->published_version_id) : null,
            'versions' => PageVersion::where('page_id', $page->id)->where('status', '!=', 'draft')->orderByDesc('version_no')->limit(20)->get(),
            'unpublished' => $this->hasUnpublishedChanges($page),
        ]);
    }

    public function updateLook(Request $request): RedirectResponse
    {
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

        // Keep every page readable: text needs 4.5:1 contrast, the accent 3:1 (WCAG AA).
        $colors = array_map('strtolower', $data['colors']);
        if (Contrast::ratio($colors['text'], $colors['background']) < 4.5) {
            throw ValidationException::withMessages(['colors.text' => __('page.contrast_text')]);
        }
        if (Contrast::ratio($colors['accent'], $colors['background']) < 3) {
            throw ValidationException::withMessages(['colors.accent' => __('page.contrast_accent')]);
        }

        $page = $this->page($request);
        $this->pages->updateDraft($page, [
            'headline_en' => $data['headline_en'], 'headline_ar' => $data['headline_ar'] ?? null,
            'intro_en' => $data['intro_en'] ?? null, 'intro_ar' => $data['intro_ar'] ?? null,
            'colors' => $colors, 'show_contact' => (bool) ($data['show_contact'] ?? false),
        ], $request->user());

        return redirect()->to(route('dashboard.page.edit').'#look')->with('success', __('page.draft_saved'));
    }

    /**
     * Bundle Two — Themes: use a ready-made theme. Sets its font and link style and starts the colours from the
     * theme's; the owner can still adjust the colours under "Look". Goes into the draft like every other change.
     */
    public function applyTheme(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', 'string', 'max:50']]);
        $theme = \App\Models\Theme::where('key', $data['theme'])->where('is_active', true)->first();
        if (! $theme) {
            throw ValidationException::withMessages(['theme' => __('marketing.theme_unknown')]);
        }

        $this->pages->updateDraft($this->page($request), [
            'theme' => $theme->key,
            'colors' => array_map('strtolower', ($theme->tokens['colors'] ?? []) + \App\Services\PageService::DEFAULT_COLORS),
        ], $request->user());

        return redirect()->to(route('dashboard.page.edit').'#theme')->with('success', __('marketing.theme_applied', ['name' => $theme->label]));
    }

    public function upload(Request $request, MediaService $media): RedirectResponse
    {
        $data = $request->validate([
            'purpose' => ['required', Rule::in(['logo', 'background'])],
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
        ]);

        $business = $request->user()->business()->first();
        $stored = $media->store($business, $request->file('file'), $data['purpose'], $request->user());
        $key = $data['purpose'] === 'logo' ? 'logo' : 'background_image';
        $this->pages->updateDraft($this->page($request), [$key => $stored->uuid], $request->user());

        return redirect()->to(route('dashboard.page.edit').'#look')->with('success', __('page.image_saved'));
    }

    public function removeImage(Request $request): RedirectResponse
    {
        $data = $request->validate(['purpose' => ['required', Rule::in(['logo', 'background'])]]);
        $key = $data['purpose'] === 'logo' ? 'logo' : 'background_image';
        $this->pages->updateDraft($this->page($request), [$key => null], $request->user());

        return redirect()->to(route('dashboard.page.edit').'#look')->with('success', __('page.image_removed'));
    }

    public function updateLinks(Request $request): RedirectResponse
    {
        // Rows left completely empty in the form are ignored.
        $rows = array_values(array_filter((array) $request->input('links', []), fn ($r) => is_array($r) && filled($r['url'] ?? null)));
        $request->merge(['links' => $rows]);

        $data = $request->validate([
            'links' => ['array', 'max:12'],
            'links.*.type' => ['required', Rule::in(PageLink::TYPES)],
            'links.*.url' => ['required', 'string', 'max:500', 'url:https,http'],
            'links.*.label_en' => ['nullable', 'string', 'max:60'],
            'links.*.label_ar' => ['nullable', 'string', 'max:60'],
            'links.*.note_en' => ['nullable', 'string', 'max:80'],
            'links.*.note_ar' => ['nullable', 'string', 'max:80'],
            'links.*.is_visible' => ['boolean'],
        ], ['links.*.url.url' => __('page.link_url_invalid')]);

        $this->pages->replaceLinks($this->page($request), $data['links'] ?? [], $request->user());

        return redirect()->to(route('dashboard.page.edit').'#links')->with('success', __('page.draft_saved'));
    }

    public function publish(Request $request): RedirectResponse
    {
        $version = $this->pages->publish($this->page($request), $request->user());

        return redirect()->to(route('dashboard.page.edit').'#publish')->with('success', __('page.published', ['n' => $version->version_no]));
    }

    public function restore(Request $request, int $version): RedirectResponse
    {
        $page = $this->page($request);
        $target = PageVersion::with('links')->where('page_id', $page->id)->findOrFail($version);
        $this->pages->restore($page, $target, $request->user());

        return redirect()->to(route('dashboard.page.edit').'#publish')->with('success', __('page.restored', ['n' => $target->version_no]));
    }

    /** The draft exactly as visitors would see it after publishing. Shown inside the editor. */
    public function preview(Request $request): Response
    {
        $business = $request->user()->business()->first();
        $draft = $this->page($request)->draft()->with('links')->first();

        return response()->view('public.page', [
            'business' => $business,
            'version' => $draft,
            'preview' => true,
            'embedUrl' => $draft->mode === 'custom_html' ? PublicPageController::draftEmbedUrl($draft) : null,
        ]);
    }

    private function page(Request $request)
    {
        return $this->pages->ensure($request->user()->business()->first(), $request->user());
    }

    private function hasUnpublishedChanges($page): bool
    {
        if (! $page->published_version_id) {
            return true;
        }

        $draft = PageVersion::with('links')->find($page->draft_version_id);
        $live = PageVersion::with('links')->find($page->published_version_id);
        $shape = fn (PageVersion $v) => [$v->settings, $v->mode, $v->custom_html_path, $v->links->map->only(['type', 'url', 'label_en', 'label_ar', 'note_en', 'note_ar', 'is_visible', 'sort'])->values()->all()];

        return $shape($draft) != $shape($live);
    }
}
