<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\ContactSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Super Admin: the email and phone customers see on the website's Contact page. */
class ContactController extends Controller
{
    public function edit(): View
    {
        return view('admin.contact', ['contact' => ContactSettings::get()]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9][0-9\-\s()]{5,}$/'],
        ], ['phone.regex' => __('admin.contact.phone_invalid')]);
        $before = ContactSettings::get();
        $after = ['email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null];
        ContactSettings::put($after);
        $audit->log('contact.updated', null, before: $before, after: $after);

        return redirect()->route('admin.contact.edit')->with('success', __('admin.contact.saved'));
    }
}
