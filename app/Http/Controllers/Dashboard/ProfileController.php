<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\BusinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The owner edits the business's public details. Page address, timezone and currency stay with
 * the Super Admin (the address is printed on NFC cards and QR codes).
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('dashboard.profile', ['business' => $request->user()->business()->first()]);
    }

    public function update(Request $request, BusinessService $businesses): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_ar' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:80'],
            'contact_phone' => ['nullable', 'string', 'max:32', 'regex:/^[0-9+\-\s()]+$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'default_locale' => ['required', Rule::in(['en', 'ar'])],
        ]);

        $businesses->update($request->user()->business()->first(), $data, $request->user());

        return redirect()->route('dashboard.profile.edit')->with('success', __('owner.profile_saved'));
    }
}
