<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRolesRequest;
use App\Models\PortalRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(?User $editing = null): View
    {
        $rolesReady = PortalRole::isReady();
        $customRoles = $rolesReady ? PortalRole::orderBy('name')->get() : collect();
        $access = [User::ROLE_ADMIN => ['full' => ['All pages, including Users & Roles']]];
        foreach (User::DEFAULT_PAGES as $key => $pages) {
            foreach ($pages as $page) {
                $access[$key]['full'][] = PortalRole::PAGES[$page]['label'];
            }
        }
        foreach ($customRoles as $role) {
            foreach ($role->permissions as $page => $level) {
                $access[$role->id][$level][] = PortalRole::PAGES[$page]['label'];
            }
        }

        return view('admin.users.index', [
            'rolesReady' => $rolesReady,
            'users' => User::orderBy('role')->orderBy('name')->get(),
            'roles' => User::ROLES + $customRoles->pluck('name', 'id')->all(),
            'access' => $access,
            'editing' => $editing,
        ]);
    }

    public function store(UserRolesRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = new User([
            'name' => $validated['name'],
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);
        $user->assignRoles($validated['roles']);
        $user->save();

        return back()->with('status', "User '{$validated['username']}' created.");
    }

    public function update(UserRolesRequest $request, User $user): RedirectResponse
    {
        $user->assignRoles($request->validated('roles'));
        $user->save();

        return to_route('admin.users.index')->with('status', "Roles updated for {$user->name}.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own active administrator account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', 'User account status updated.');
    }
}
