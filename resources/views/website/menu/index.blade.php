{{-- The digital menu: sections with their products. Changes are visible to customers right away. --}}
<x-dynamic-component :component="$admin ? 'layouts.admin' : 'layouts.owner'" :title="$admin ? __('menu.title_admin', ['name' => $business->label]) : __('menu.title')" :purpose="__('menu.purpose')">
    <div class="flex flex-wrap gap-3 mb-8">
        @if ($categories->isNotEmpty())<a href="{{ $r('menu.item.create') }}" class="btn">{{ __('menu.add_item') }}</a>@endif
        <a href="{{ $r('edit') }}#step-3" class="btn btn-quiet">{{ __('menu.back_to_website') }}</a>
        @if ($categories->contains(fn ($c) => $c->is_visible && $c->items->contains('is_available', true)))<a href="{{ route('menu.show', $business->slug) }}" target="_blank" rel="noopener" class="btn btn-quiet">{{ __('menu.open_public') }}</a>@endif
    </div>
    @error('category')<p class="flash flash-error" role="alert">{{ $message }}</p>@enderror

    @if ($categories->isEmpty())
        <x-admin.empty :title="__('menu.none')" :text="__('menu.none_text')" />
    @endif

    @foreach ($categories as $category)
        <section class="menu-edit" id="category-{{ $category->id }}" aria-labelledby="cat-h-{{ $category->id }}">
            <div class="menu-edit__head">
                <h2 id="cat-h-{{ $category->id }}">{{ $category->label }} @unless ($category->is_visible)<span class="chip-plan">{{ __('menu.hidden') }}</span>@endunless</h2>
                <div class="menu-edit__tools">
                    <form method="POST" action="{{ $r('menu.category.move', ['category' => $category->id, 'direction' => 'up']) }}">@csrf<button class="chip-btn" @disabled($loop->first) aria-label="{{ __('marketing.move_up', ['name' => $category->label]) }}">↑</button></form>
                    <form method="POST" action="{{ $r('menu.category.move', ['category' => $category->id, 'direction' => 'down']) }}">@csrf<button class="chip-btn" @disabled($loop->last) aria-label="{{ __('marketing.move_down', ['name' => $category->label]) }}">↓</button></form>
                    <a href="{{ $r('menu.item.create', ['category' => $category->id]) }}" class="chip-btn">{{ __('menu.add_item') }}</a>
                </div>
            </div>
            @if ($category->items->isEmpty())
                <p class="text-[13px] text-mute py-3">{{ __('menu.category_empty') }}</p>
            @else
                <ul class="menu-edit__items">
                    @foreach ($category->items as $item)
                        <li id="item-{{ $item->id }}" @class(['is-off' => ! $item->is_available])>
                            @if ($item->media)<img src="{{ route('media.show', $item->media->uuid) }}" alt="" width="56" height="56" loading="lazy">@else<span class="menu-edit__noimg" aria-hidden="true"></span>@endif
                            <a href="{{ $r('menu.item.edit', ['item' => $item->id]) }}" class="menu-edit__name">{{ $item->label }}<small>{{ $item->price !== null ? fmt_money($item->price, $business->currency) : __('menu.no_price') }}</small></a>
                            <div class="menu-edit__tools">
                                <form method="POST" action="{{ $r('menu.item.toggle', ['item' => $item->id]) }}">@csrf<button class="chip-btn">{{ $item->is_available ? __('menu.mark_sold_out') : __('menu.mark_available') }}</button></form>
                                <form method="POST" action="{{ $r('menu.item.move', ['item' => $item->id, 'direction' => 'up']) }}">@csrf<button class="chip-btn" @disabled($loop->first) aria-label="{{ __('marketing.move_up', ['name' => $item->label]) }}">↑</button></form>
                                <form method="POST" action="{{ $r('menu.item.move', ['item' => $item->id, 'direction' => 'down']) }}">@csrf<button class="chip-btn" @disabled($loop->last) aria-label="{{ __('marketing.move_down', ['name' => $item->label]) }}">↓</button></form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <details class="mt-2">
                <summary class="text-[13px] cursor-pointer">{{ __('menu.edit_category') }}</summary>
                <form method="POST" action="{{ $r('menu.category.update', ['category' => $category->id]) }}" class="mt-3 max-w-2xl">
                    @csrf @method('PUT')
                    <div class="grid sm:grid-cols-2 gap-x-6">
                        <div class="field"><label for="c-en-{{ $category->id }}">{{ __('marketing.name_en') }}</label><input id="c-en-{{ $category->id }}" name="name_en" value="{{ $category->name_en }}" maxlength="80" class="input"></div>
                        <div class="field"><label for="c-ar-{{ $category->id }}">{{ __('marketing.name_ar') }}</label><input id="c-ar-{{ $category->id }}" name="name_ar" value="{{ $category->name_ar }}" maxlength="80" class="input" dir="rtl"></div>
                    </div>
                    <input type="hidden" name="is_visible" value="0">
                    <label class="flex gap-2 items-center text-[14px] mt-3"><input type="checkbox" name="is_visible" value="1" @checked($category->is_visible)> {{ __('menu.category_visible') }}</label>
                    <button class="btn btn-quiet btn-sm mt-4">{{ __('marketing.save') }}</button>
                </form>
                @if ($category->items->isEmpty())
                    <x-admin.action class="mt-4" :action="$r('menu.category.destroy', ['category' => $category->id])" method="DELETE" :label="__('menu.delete_category')" :confirm="__('menu.delete_category_confirm')" danger />
                @endif
            </details>
        </section>
    @endforeach

    <section class="menu-edit" aria-labelledby="new-cat-h">
        <h2 id="new-cat-h">{{ $categories->isEmpty() ? __('menu.first_category') : __('menu.add_category') }}</h2>
        <p class="hint">{{ __('menu.category_hint') }}</p>
        <form method="POST" action="{{ $r('menu.category.store') }}" class="mt-3 max-w-2xl">
            @csrf
            <div class="grid sm:grid-cols-2 gap-x-6">
                <x-admin.field name="name_en" :label="__('marketing.name_en')" maxlength="80" />
                <x-admin.field name="name_ar" :label="__('marketing.name_ar')" maxlength="80" dir="rtl" />
            </div>
            <button class="btn mt-4">{{ __('menu.add_category') }}</button>
        </form>
    </section>
</x-dynamic-component>
