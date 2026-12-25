<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PortalRoleRequest;
use App\Models\PortalRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortalRoleController extends Controller
{
    public function index(?PortalRole $role = null): View
    {
        return view('admin.users.roles', [
            'editing' => $role,
            'roles' => PortalRole::orderBy('name')->get(),
            'pages' => PortalRole::PAGES,
        ]);
    }

    public function store(PortalRoleRequest $request): RedirectResponse
    {
        $role = PortalRole::create($request->validated());

        return to_route('admin.users.index')->with('status', "Role '{$role->name}' created. Select it under Assign Roles.");
    }

    public function update(PortalRoleRequest $request, PortalRole $role): RedirectResponse
    {
        $role->update($request->validated());

        return to_route('admin.roles.index')->with('status', "Role '{$role->name}' updated for all assigned users.");
    }
}
