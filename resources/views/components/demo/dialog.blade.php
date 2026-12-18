{{-- Sample-data demo of a bundle in a dialog (owner and Super Admin dashboards). Opened by <x-demo.buttons>. --}}
@php $ar = app()->getLocale() === 'ar'; @endphp
    <dialog class="demo-dialog" data-demo-dialog aria-labelledby="demo-dialog-title">
        <div class="flex items-center justify-between gap-4 px-5 py-3 border-b border-rule">
            <div class="min-w-0">
                <p id="demo-dialog-title" class="font-semibold text-[15px] truncate" data-demo-title></p>
                <p class="text-[12.5px] text-mute">{{ __('owner.demo_note') }}</p>
            </div>
            <form method="dialog"><button class="btn btn-quiet btn-sm" value="close">{{ __('owner.demo_close') }}</button></form>
        </div>
        <div class="relative flex-1 bg-paper">
            <p class="absolute inset-0 grid place-items-center text-mute text-[13px]" data-demo-loading>{{ __('astrea.loading') }}</p>
            <iframe class="relative w-full h-full" title="{{ __('owner.try_demo') }}" data-demo-frame
                    data-src-base="{{ route('site.demos') }}" data-lang="{{ $ar ? 'ar' : 'en' }}"
                    referrerpolicy="same-origin" loading="lazy"></iframe>
        </div>
    </dialog>
