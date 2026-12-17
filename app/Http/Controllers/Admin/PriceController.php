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
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bundle_id' => ['nullable', 'integer', 'exists:bundles,id'],
            'period' => ['required', Rule::in(['monthly', 'yearly', 'one_time'])],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'active_from' => ['nullable', 'date'],
        ]);
        $data['currency'] = strtoupper($data['currency']);
        $data['active_from'] ??= now()->toDateString();

        $price = Price::create($data);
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
}
