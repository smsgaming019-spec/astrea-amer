<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The owner creates and manages the business's staff. Staff get only the permissions ticked. */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        return view('dashboard.staff.index', [
            'staff' => User::where('business_id', $request->user()->business_id)->where('role', Role::Staff->value)->with('permissions')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.staff.form', ['member' => new User(['locale' => app()->getLocale()]), 'permissions' => $this->permissions(), 'current' => []]);
    }

    public function store(Request $request, AccountService $accounts): RedirectResponse
    {
        $data = $request->validate($this->rules());
        [$member, $url] = $accounts->createBusinessUser($request->user()->business()->first(), Role::Staff, $data, $request->user(), $data['permissions'] ?? []);

        return redirect()->route('dashboard.staff.edit', $member)->with('success', __('owner.staff_created'))->with('setup_url', $url);
    }

    public function edit(Request $request, User $member): View
    {
        Gate::authorize('update', $member);

        return view('dashboard.staff.form', ['member' => $member, 'permissions' => $this->permissions(), 'current' => $member->permissions->pluck('id')->all()]);
    }

    public function update(Request $request, User $member, AccountService $accounts): RedirectResponse
    {
        Gate::authorize('update', $member);
        $data = $request->validate($this->rules($member));
        $accounts->update($member, $data, $request->user(), $data['permissions'] ?? []);

        return redirect()->route('dashboard.staff.edit', $member)->with('success', __('owner.staff_saved'));
    }

    public function suspend(Request $request, User $member, AccountService $accounts): RedirectResponse
    {
        Gate::authorize('suspend', $member);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $accounts->suspend($member, $request->user(), $data['reason']);

        return back()->with('success', __('owner.staff_suspended'));
    }

    public function reactivate(Request $request, User $member, AccountService $accounts): RedirectResponse
    {
        Gate::authorize('suspend', $member);
        $accounts->reactivate($member, $request->user());

        return back()->with('success', __('owner.staff_reactivated'));
    }

    public function setupLink(Request $request, User $member, AccountService $accounts): RedirectResponse
    {
        Gate::authorize('update', $member);
        $url = $accounts->sendSetupLink($member, $request->user());

        return back()->with('success', __('owner.setup_link_sent'))->with('setup_url', $url);
    }

    private function rules(?User $member = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($member?->id)],
            'locale' => ['required', Rule::in(['en', 'ar'])],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ];
    }

    private function permissions()
    {
        return Permission::orderBy('group')->orderBy('id')->get()->groupBy('group');
    }
}
