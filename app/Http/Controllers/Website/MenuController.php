<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\EntitlementService;
use App\Services\MediaService;
use App\Services\Website\MenuService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The digital menu, for the Super Admin (any business) and the owner / staff with page.edit (their own).
 * Changes are content, like offers: visitors see them right away, without publishing the website again.
 */
class MenuController extends Controller
{
    use ResolvesWebsite;

    public function __construct(private MenuService $menus, private TenantContext $tenant, private EntitlementService $entitlements)
    {
    }

    public function index(Request $request): View
    {
        [$business, $admin] = $this->site($request);

        return $this->tenant->forBusiness($business->id, fn () => view('website.menu.index', $this->shared($business, $admin) + [
            'categories' => MenuCategory::with('items.media')->orderBy('sort')->orderBy('id')->get(),
        ]));
    }

    public function itemForm(Request $request): View
    {
        [$business, $admin] = $this->site($request);

        return $this->tenant->forBusiness($business->id, fn () => view('website.menu.item', $this->shared($business, $admin) + [
            'item' => $this->row($request, $business, 'item', MenuItem::class)?->load('media') ?? (new MenuItem)->forceFill(['is_available' => true, 'menu_category_id' => (int) $request->query('category')]),
            'categories' => MenuCategory::orderBy('sort')->orderBy('id')->get(),
        ]));
    }

    public function saveCategory(Request $request): RedirectResponse
    {
        [$business, $admin] = $this->site($request);
        $category = $this->row($request, $business, 'category', MenuCategory::class);
        $data = $request->validate([
            'name_en' => ['nullable', 'string', 'max:80', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:80'],
            'is_visible' => ['boolean'],
        ]);
        $saved = $this->menus->saveCategory($business, $category, $data, $request->user());

        return $this->back($business, $admin, __('menu.category_saved'), 'category-'.$saved->id);
    }

    public function saveItem(Request $request, MediaService $media): RedirectResponse
    {
        [$business, $admin] = $this->site($request);
        $item = $this->row($request, $business, 'item', MenuItem::class);
        $data = $request->validate([
            'menu_category_id' => ['required', 'integer'],
            'name_en' => ['nullable', 'string', 'max:80', 'required_without:name_ar'],
            'name_ar' => ['nullable', 'string', 'max:80'],
            'description_en' => ['nullable', 'string', 'max:300'],
            'description_ar' => ['nullable', 'string', 'max:300'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'is_available' => ['boolean'],
            'image' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
            'remove_image' => ['boolean'],
        ]);

        $old = $item ? $this->tenant->forBusiness($business->id, fn () => $item->media) : null;
        if ($request->hasFile('image')) {
            $data['media_id'] = $media->store($business, $request->file('image'), 'menu', $request->user())->id;
        } elseif ($request->boolean('remove_image')) {
            $data['media_id'] = null;
        }
        $saved = $this->menus->saveItem($business, $item, $data, $request->user());
        if ($old && $old->id !== $saved->media_id) {
            $media->discard($old, $request->user());
        }

        return $this->back($business, $admin, __('menu.item_saved'), 'item-'.$saved->id);
    }

    /** Sold out / available again, without opening the form. */
    public function toggleItem(Request $request): RedirectResponse
    {
        [$business, $admin] = $this->site($request);
        $item = $this->row($request, $business, 'item', MenuItem::class);
        $this->menus->saveItem($business, $item, ['is_available' => ! $item->is_available] + $item->only(['menu_category_id', 'name_en', 'name_ar', 'description_en', 'description_ar', 'price']), $request->user());

        return $this->back($business, $admin, __('menu.item_saved'), 'item-'.$item->id);
    }

    public function moveCategory(Request $request): RedirectResponse
    {
        return $this->move($request, 'category', MenuCategory::class);
    }

    public function moveItem(Request $request): RedirectResponse
    {
        return $this->move($request, 'item', MenuItem::class);
    }

    public function deleteCategory(Request $request): RedirectResponse
    {
        [$business, $admin] = $this->site($request);
        $this->menus->delete($business, $this->row($request, $business, 'category', MenuCategory::class), $request->user());

        return $this->back($business, $admin, __('menu.category_deleted'));
    }

    public function deleteItem(Request $request, MediaService $media): RedirectResponse
    {
        [$business, $admin] = $this->site($request);
        $item = $this->row($request, $business, 'item', MenuItem::class);
        $image = $this->tenant->forBusiness($business->id, fn () => $item->media);
        $this->menus->delete($business, $item, $request->user());
        if ($image) {
            $media->discard($image, $request->user());
        }

        return $this->back($business, $admin, __('menu.item_deleted'));
    }

    private function move(Request $request, string $param, string $model): RedirectResponse
    {
        [$business, $admin] = $this->site($request);
        abort_unless(in_array($request->route('direction'), ['up', 'down'], true), 404);
        $row = $this->row($request, $business, $param, $model);
        $this->menus->move($business, $row, $request->route('direction') === 'up' ? -1 : 1, $request->user());

        return $this->back($business, $admin, null, $param.'-'.$row->id);
    }

    /** @return array{0: Business, 1: bool} the business, only when its plan includes the menu */
    private function site(Request $request): array
    {
        $context = $this->context($request);
        abort_unless($this->entitlements->isEnabled($context[0], 'menu'), 403, __('admin.feature_locked'));

        return $context;
    }

    /** The row named in the URL, looked up inside this business only (404 otherwise); null when the URL has none. */
    private function row(Request $request, Business $business, string $param, string $model): MenuCategory|MenuItem|null
    {
        $id = $request->route($param);

        return $id === null ? null : $this->tenant->forBusiness($business->id, fn () => $model::findOrFail((int) $id));
    }

    private function shared(Business $business, bool $admin): array
    {
        return ['business' => $business, 'admin' => $admin, 'r' => fn (string $name, array $params = []) => $this->route($business, $admin, $name, $params)];
    }

    private function back(Business $business, bool $admin, ?string $message, string $anchor = ''): RedirectResponse
    {
        $to = redirect()->to($this->route($business, $admin, 'menu.index').($anchor ? '#'.$anchor : ''));

        return $message ? $to->with('success', $message) : $to;
    }
}
