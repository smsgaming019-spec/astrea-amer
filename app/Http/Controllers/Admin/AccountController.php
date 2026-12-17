<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AccountRequest;
use App\Http\Requests\Admin\ReasonRequest;
use App\Models\Business;
use App\Models\Permission;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(private AccountService $service)
    {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::query()->with('business')
            ->when($q !== '', fn ($u) => $u->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->when(in_array($role, ['super_admin', 'owner', 'staff'], true), fn ($u) => $u->where('role', $role))
            ->when(in_array($status, ['active', 'suspended'], true), fn ($u) => $u->where('status', $status))
            ->when($request->integer('business'), fn ($u, $id) => $u->where('business_id', $id))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('admin.accounts.index', compact('users', 'q', 'role', 'status'));
    }

    public function create(Request $request)
    {
        return view('admin.accounts.form', [
            'user' => new User(['locale' => 'en']),
            'businesses' => Business::where('is_demo', false)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']),
            'permissions' => Permission::orderBy('group')->orderBy('id')->get(),
            'selectedBusiness' => $request->integer('business') ?: null,
            'selectedRole' => in_array($request->query('role'), ['owner', 'staff'], true) ? $request->query('role') : 'owner',
            'granted' => [],
        ]);
    }

    public function store(AccountRequest $request)
    {
        $data = $request->validated();
        $business = Business::findOrFail($data['business_id']);
        $role = Role::from($data['role']);

        [$user, $url] = $this->service->createBusinessUser($business, $role, $data, $request->user(), $role === Role::Staff ? ($data['permissions'] ?? []) : []);

        return redirect()->route('admin.accounts.edit', $user)
            ->with('success', __('admin.account_created'))
            ->with('setup_url', $url);
    }

    public function edit(User $user)
    {
        return view('admin.accounts.form', [
            'user' => $user,
            'businesses' => collect(),
            'permissions' => Permission::orderBy('group')->orderBy('id')->get(),
            'selectedBusiness' => $user->business_id,
            'selectedRole' => $user->role->value,
            'granted' => $user->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(AccountRequest $request, User $user)
    {
        abort_if($user->isSuperAdmin() && ! $user->is($request->user()), 403);

        $data = $request->validated();
        $this->service->update($user, $data, $request->user(), $user->isStaff() ? ($data['permissions'] ?? []) : null);

        return back()->with('success', __('admin.saved'));
    }

    public function suspend(ReasonRequest $request, User $user)
    {
        abort_if($user->isSuperAdmin(), 403);
        $this->service->suspend($user, $request->user(), $request->validated('reason'));

        return back()->with('success', __('admin.account_suspended'));
    }

    public function reactivate(Request $request, User $user)
    {
        abort_if($user->isSuperAdmin(), 403);
        $this->service->reactivate($user, $request->user());

        return back()->with('success', __('admin.account_reactivated'));
    }

    public function setupLink(Request $request, User $user)
    {
        abort_if($user->isSuperAdmin(), 403);
        $url = $this->service->sendSetupLink($user, $request->user());

        return back()->with('success', __('admin.setup_link_sent'))->with('setup_url', $url);
    }
}
