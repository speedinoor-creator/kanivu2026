<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PortalRoleRequest;
use App\Models\PortalRole;
use App\Models\User;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PortalRoleController extends Controller
{
    public function index(?PortalRole $role = null): View|RedirectResponse
    {
        if (! PortalRole::isReady()) {
            return to_route('admin.users.index');
        }

        return view('admin.users.roles', [
            'editing' => $role,
            'roles' => PortalRole::orderBy('name')->get(),
            'pages' => PortalRole::PAGES,
        ]);
    }

    public function setup(Migrator $migrator): RedirectResponse
    {
        $paths = [];
        if (! Schema::hasColumn('users', 'additional_roles')) {
            $paths[] = database_path('migrations/2026_12_21_140105_add_additional_roles_to_users_table.php');
        }
        if (! Schema::hasTable('portal_roles')) {
            $paths[] = database_path('migrations/2026_12_24_212559_create_portal_roles_table.php');
        }

        if ($paths !== []) {
            try {
                if (! $migrator->repositoryExists()) {
                    $migrator->getRepository()->createRepository();
                }
                $migrator->run($paths);
            } catch (QueryException $exception) {
                report($exception);
            }
        }

        if (! PortalRole::isReady()) {
            return to_route('admin.users.index')->withErrors([
                'roles' => 'Role setup could not finish. Ask the hosting administrator to check database permissions and the migration history.',
            ]);
        }

        return to_route('admin.users.index')->with('status', 'Role setup complete. You can now create and assign roles.');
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

    public function destroy(PortalRole $role): RedirectResponse
    {
        if (! PortalRole::isReady()) {
            return to_route('admin.users.index');
        }

        DB::transaction(function () use ($role): void {
            User::query()
                ->where('role', $role->id)
                ->orWhereJsonContains('additional_roles', $role->id)
                ->get()
                ->each(function (User $user) use ($role): void {
                    $additionalRoles = array_values(array_filter(
                        $user->additional_roles ?? [],
                        fn (mixed $assignedRole): bool => $assignedRole !== $role->id
                    ));

                    if ($user->role === $role->id) {
                        $user->role = array_shift($additionalRoles) ?? '';
                    }

                    $user->additional_roles = $additionalRoles;
                    $user->save();
                });

            $role->delete();
        });

        return to_route('admin.roles.index')->with('status', "Role '{$role->name}' deleted.");
    }
}
