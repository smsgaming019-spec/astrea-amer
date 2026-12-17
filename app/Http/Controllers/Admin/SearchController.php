<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $results = ['businesses' => collect(), 'users' => collect(), 'invoices' => collect()];

        if (mb_strlen($q) >= 2) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q).'%';
            $results = [
                'businesses' => Business::where(fn ($w) => $w->where('name_en', 'like', $like)->orWhere('name_ar', 'like', $like)->orWhere('slug', 'like', $like)->orWhere('contact_phone', 'like', $like)->orWhere('contact_email', 'like', $like))->limit(20)->get(),
                'users' => User::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))->with('business')->limit(20)->get(),
                'invoices' => Invoice::where('number', 'like', $like)->limit(20)->get(),
            ];
        }

        return view('admin.search', ['q' => $q, 'results' => $results, 'businessNames' => Business::withTrashed()->get(['id', 'name_en', 'name_ar', 'name_ar'])->pluck('label', 'id')]);
    }
}
