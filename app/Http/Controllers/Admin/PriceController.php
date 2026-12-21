<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Price;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Price list. Prices are never edited in place (history matters): a price is ended and a new one added.
 */
class PriceController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index()
    {
        return view('admin.prices.index', [
            'prices' => Price::orderByRaw('active_to IS NOT NULL')->orderBy('bundle_id')->orderBy('period')->get(),
            'bundles' => Bundle::orderBy('sort')->get(),
            'payment' => \App\Support\PaymentSettings::get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bundle_id' => ['required', 'integer', Rule::exists('bundles', 'id')->whereNotNull('tier')],
            'period' => ['required', Rule::in(array_keys(\App\Support\PlanCatalog::PERIODS))],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'active_from' => ['nullable', 'date'],
        ]);
        $data['currency'] = strtoupper($data['currency']);
        $data['active_from'] ??= now()->toDateString();

        // One current price per plan and period: the new one ends the old one (history is kept).
        $price = \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            Price::where('bundle_id', $data['bundle_id'])->where('period', $data['period'])->whereNull('active_to')->get()
                ->each(function (Price $old) {
                    $old->forceFill(['active_to' => now()->toDateString()])->save();
                    $this->audit->log('price.ended', $old, after: ['active_to' => $old->active_to->toDateString(), 'replaced' => true]);
                });

            return Price::create($data);
        });
        $this->audit->log('price.created', $price, after: $data);

        return back()->with('success', __('admin.price_added'));
    }

    public function end(Request $request, Price $price)
    {
        if ($price->active_to !== null) {
            return back()->with('error', __('admin.price_already_ended'));
        }

        $price->forceFill(['active_to' => now()->toDateString()])->save();
        $this->audit->log('price.ended', $price, after: ['active_to' => $price->active_to->toDateString()]);

        return back()->with('success', __('admin.price_ended'));
    }

    /** How owners pay (shown in every plan request) and whether a receipt is required. */
    public function payment(Request $request)
    {
        $data = $request->validate([
            'instructions_en' => ['nullable', 'string', 'max:2000'],
            'instructions_ar' => ['nullable', 'string', 'max:2000'],
            'receipt_required' => ['nullable', 'boolean'],
        ]);
        $before = \App\Support\PaymentSettings::get();
        $after = ['en' => trim((string) ($data['instructions_en'] ?? '')), 'ar' => trim((string) ($data['instructions_ar'] ?? '')), 'receipt_required' => (bool) ($data['receipt_required'] ?? false)];
        \App\Support\PaymentSettings::put($after);
        $this->audit->log('payment_instructions.updated', null, before: $before, after: $after);

        return back()->with('success', __('admin.payment_instructions_saved'));
    }
}
