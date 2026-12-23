{{-- The one confirmation dialog, used by every form with data-confirm (app.js). --}}
<dialog id="confirm-dialog" class="confirm">
    <form method="dialog" class="p-6">
        <p class="section-label">{{ __('admin.please_confirm') }}</p>
        <p data-confirm-text class="mt-3 text-[15px] whitespace-pre-line"></p>
        <div class="mt-6 flex gap-2 justify-end">
            <button value="no" class="btn btn-quiet">{{ __('admin.cancel') }}</button>
            <button value="yes" class="btn">{{ __('admin.confirm') }}</button>
        </div>
    </form>
</dialog>
