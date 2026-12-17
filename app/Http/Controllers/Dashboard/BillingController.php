<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only: the business's subscriptions and invoices. Payments are arranged with ASTREA. */
class BillingController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('dashboard.billing', [
            'business' => $request->user()->business()->first(),
            'subscriptions' => Subscription::latest('starts_at')->get(),
            'invoices' => Invoice::with('items')->where('status', '!=', 'draft')->latest('id')->get(),
            'bundleNames' => Bundle::all()->pluck('label', 'id'),
        ]);
    }
}
