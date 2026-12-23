<?php

namespace App\Services\Website;

use App\Models\Business;
use App\Models\Event;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The digital menu: categories, products, order, and what visitors see right now.
 * While an offer or event line that points at a product is live, the product shows that lower price;
 * the stored price is never changed, so it comes back by itself when the offer ends.
 */
class MenuService
{
    public function __construct(private TenantContext $tenant, private AuditLogger $audit)
    {
    }

    /**
     * Visible categories that have at least one available product.
     *
     * @param  Collection<int, \App\Models\Offer>  $offers  live offers (from PageComposer)
     * @return Collection<int, MenuCategory>
     */
    public function visible(Business $business, Collection $offers, ?Event $event): Collection
    {
        return $this->tenant->forBusiness($business->id, function () use ($offers, $event) {
            $categories = MenuCategory::where('is_visible', true)
                ->with(['items' => fn ($q) => $q->where('is_available', true)->with('media')])
                ->orderBy('sort')->orderBy('id')->get()
                ->filter(fn (MenuCategory $c) => $c->items->isNotEmpty())->values();

            $lower = []; // item id => list of callables that turn the base price into the live price
            foreach ($offers as $offer) {
                if ($offer->menu_item_id && $offer->new_price !== null) {
                    $lower[$offer->menu_item_id][] = fn () => (float) $offer->new_price;
                }
            }
            foreach ($event?->items ?? [] as $line) {
                if ($line->menu_item_id) {
                    $lower[$line->menu_item_id][] = fn (float $base) => $line->priceFrom($base);
                }
            }
            foreach ($categories as $category) {
                foreach ($category->items as $item) {
                    if ($item->price === null || ! isset($lower[$item->id])) {
                        continue;
                    }
                    $base = (float) $item->price;
                    $best = collect($lower[$item->id])->map(fn ($f) => $f($base))->filter(fn ($p) => $p !== null && $p < $base)->min();
                    $item->livePrice = $best;
                }
            }

            return $categories;
        });
    }

    public function saveCategory(Business $business, ?MenuCategory $category, array $data, User $actor): MenuCategory
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $category, $data, $actor) {
            $category ??= new MenuCategory;
            if (! $category->exists && MenuCategory::count() >= MenuCategory::MAX) {
                throw ValidationException::withMessages(['name_en' => __('menu.category_limit', ['max' => MenuCategory::MAX])]);
            }
            $before = $category->exists ? $category->only(['name_en', 'name_ar', 'is_visible']) : [];
            $category->forceFill([
                'business_id' => $business->id,
                'name_en' => $data['name_en'] ?? null,
                'name_ar' => $data['name_ar'] ?? null,
                'is_visible' => (bool) ($data['is_visible'] ?? true),
                'sort' => $category->exists ? $category->sort : (int) MenuCategory::max('sort') + 1,
            ])->save();
            $this->audit->log($before ? 'menu.category_updated' : 'menu.category_created', $category, $before, $category->only(['name_en', 'name_ar', 'is_visible']), $actor, $business->id);

            return $category;
        }));
    }

    public function saveItem(Business $business, ?MenuItem $item, array $data, User $actor): MenuItem
    {
        return $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $item, $data, $actor) {
            // Tenant-scoped lookup: a category of another business is simply not found.
            $category = MenuCategory::find((int) $data['menu_category_id']);
            if (! $category) {
                throw ValidationException::withMessages(['menu_category_id' => __('menu.choose_category')]);
            }
            $item ??= new MenuItem;
            if (! $item->exists && MenuItem::count() >= MenuItem::MAX) {
                throw ValidationException::withMessages(['name_en' => __('menu.item_limit', ['max' => MenuItem::MAX])]);
            }
            $fields = ['name_en', 'name_ar', 'price', 'menu_category_id', 'is_available', 'media_id'];
            $before = $item->exists ? $item->only($fields) : [];
            $moved = ! $item->exists || $item->menu_category_id !== $category->id;
            $item->forceFill([
                'business_id' => $business->id,
                'menu_category_id' => $category->id,
                'name_en' => $data['name_en'] ?? null,
                'name_ar' => $data['name_ar'] ?? null,
                'description_en' => $data['description_en'] ?? null,
                'description_ar' => $data['description_ar'] ?? null,
                'price' => $data['price'] ?? null,
                'is_available' => (bool) ($data['is_available'] ?? true),
                'sort' => $moved ? (int) MenuItem::where('menu_category_id', $category->id)->max('sort') + 1 : $item->sort,
            ]);
            if (array_key_exists('media_id', $data)) {
                $item->media_id = $data['media_id'];
            }
            $item->save();
            $this->audit->log($before ? 'menu.item_updated' : 'menu.item_created', $item, $before, $item->only($fields), $actor, $business->id);

            return $item;
        }));
    }

    /** Move one place up (-1) or down (1): a category in the menu, or a product inside its category. */
    public function move(Business $business, MenuCategory|MenuItem $row, int $direction, User $actor): void
    {
        $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $row, $direction, $actor) {
            $siblings = fn (): Builder => $row instanceof MenuItem ? MenuItem::where('menu_category_id', $row->menu_category_id) : MenuCategory::query();
            $ids = $siblings()->orderBy('sort')->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $i = array_search($row->id, $ids, true);
            $j = $i === false ? null : $i + ($direction < 0 ? -1 : 1);
            if ($j === null || ! isset($ids[$j])) {
                return;
            }
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $sort => $id) {
                $siblings()->whereKey($id)->update(['sort' => $sort]);
            }
            $this->audit->log($row instanceof MenuItem ? 'menu.item_moved' : 'menu.category_moved', $row, ['position' => $i + 1], ['position' => $j + 1], $actor, $business->id);
        }));
    }

    /** Deletes a product, or a category that is already empty. */
    public function delete(Business $business, MenuCategory|MenuItem $row, User $actor): void
    {
        $this->tenant->forBusiness($business->id, fn () => DB::transaction(function () use ($business, $row, $actor) {
            if ($row instanceof MenuCategory && MenuItem::where('menu_category_id', $row->id)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['category' => __('menu.category_not_empty')]);
            }
            $this->audit->log($row instanceof MenuItem ? 'menu.item_deleted' : 'menu.category_deleted', $row, $row->only(['name_en', 'name_ar']), [], $actor, $business->id);
            $row->delete();
        }));
    }
}
