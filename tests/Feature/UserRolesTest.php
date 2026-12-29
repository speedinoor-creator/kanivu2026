<?php

namespace Tests\Feature;

use App\Models\PortalRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['username' => $role, 'role' => $role, 'is_active' => true]);
    }

    public function test_an_admin_can_assign_and_revoke_custom_roles_for_an_existing_user(): void
    {
        $admin = $this->userWithRole('admin');
        $accountant = $this->userWithRole('accountant');
        $financeRole = PortalRole::factory()->create([
            'name' => 'Finance team',
            'permissions' => ['dashboard' => 'full', 'accounting' => 'full'],
        ]);
        $careRole = PortalRole::factory()->create([
            'name' => 'Care team',
            'permissions' => ['dashboard' => 'full', 'meds' => 'full', 'qr-meds' => 'full'],
        ]);
        $edit = route('admin.users.edit', $accountant);
        $update = route('admin.users.update', $accountant);

        $this->actingAs($accountant)->get('/admin/meds')->assertForbidden();
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('Create Account')->assertSee($edit);
        $this->get($edit)->assertOk()->assertSee('Save Changes')->assertDontSee('value="accountant"', false)
            ->assertDontSee('value="staff"', false)->assertDontSee('value="caretaker"', false);
        $this->patch($update, ['roles' => [$careRole->id, $financeRole->id]])
            ->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

        $this->get($edit)->assertOk()
            ->assertSee('value="'.$careRole->id.'" checked', false)
            ->assertSee('value="'.$financeRole->id.'" checked', false);
        $this->actingAs($accountant->refresh())->get('/dashboard')->assertOk()
            ->assertSee('Care team, Finance team')->assertSee('Resident Care')->assertSee('This Month Income')
            ->assertDontSee('Website Inquiries');
        foreach (['/admin/accounting', '/admin/meds', '/qr/meds'] as $path) {
            $this->get($path)->assertOk();
        }
        foreach (['/admin/users', '/admin/cms', '/admin/food', '/qr/food'] as $path) {
            $this->get($path)->assertForbidden();
        }

        $this->actingAs($admin)->patch($update, ['roles' => [$financeRole->id]])->assertSessionHasNoErrors();
        $this->actingAs($accountant->refresh())->get('/admin/accounting')->assertOk();
        $this->get('/qr/meds')->assertForbidden();
        $this->get('/admin/meds')->assertForbidden();
    }

    public function test_an_admin_can_create_a_user_with_multiple_roles(): void
    {
        $admin = $this->userWithRole('admin');
        $cmsRole = PortalRole::factory()->create([
            'name' => 'CMS team',
            'permissions' => ['dashboard' => 'read', 'cms' => 'full'],
        ]);
        $careRole = PortalRole::factory()->create([
            'name' => 'Care team',
            'permissions' => ['dashboard' => 'read', 'meds' => 'full'],
        ]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Test User',
            'username' => 'testuser',
            'email' => 'test@example.org',
            'password' => 'example-password',
            'roles' => [$cmsRole->id, $careRole->id],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $user = User::where('username', 'testuser')->firstOrFail();
        $this->assertTrue($user->can('manage-cms'));
        $this->assertTrue($user->can('manage-meds'));
        $this->assertFalse($user->can('manage-accounting'));
        $this->assertFalse($user->can('manage-users'));
    }

    public function test_guests_must_sign_in_before_editing_roles(): void
    {
        $accountant = $this->userWithRole('accountant');

        $this->get(route('admin.users.edit', $accountant))->assertRedirect(route('login'));
        $this->patch(route('admin.users.update', $accountant), ['roles' => ['admin']])->assertRedirect(route('login'));

        $this->assertFalse($accountant->refresh()->isAdmin());
    }

    public static function otherRoles(): array
    {
        return ['accountant' => ['accountant'], 'caretaker' => ['caretaker'], 'staff' => ['staff']];
    }

    #[DataProvider('otherRoles')]
    public function test_non_admins_cannot_grant_themselves_access(string $role): void
    {
        $user = $this->userWithRole($role);

        $this->actingAs($user)->get(route('admin.users.edit', $user))->assertForbidden();
        $this->patch(route('admin.users.update', $user), ['roles' => ['admin']])->assertForbidden();
        $this->assertFalse($user->refresh()->isAdmin());
    }

    public function test_legacy_builtin_roles_no_longer_grant_default_page_access(): void
    {
        foreach (['staff', 'caretaker', 'accountant'] as $role) {
            $user = $this->userWithRole($role);

            foreach (array_keys(PortalRole::PAGES) as $page) {
                $this->assertNull($user->pageAccess($page), "{$role} unexpectedly has access to {$page}.");
            }
        }
    }

    public function test_an_administrator_cannot_remove_their_own_admin_access(): void
    {
        $admin = $this->userWithRole('admin');
        $customRole = PortalRole::factory()->create([
            'name' => 'Dashboard viewer',
            'permissions' => ['dashboard' => 'read'],
        ]);

        $this->actingAs($admin)->patch(route('admin.users.update', $admin), ['roles' => [$customRole->id]])
            ->assertSessionHasErrors(['roles' => 'You cannot remove your own Administrator role.']);
        $this->assertTrue($admin->refresh()->isAdmin());
    }

    public function test_changing_roles_preserves_account_status_and_credentials(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('accountant');
        $viewerRole = PortalRole::factory()->create([
            'name' => 'Operations viewer',
            'permissions' => ['dashboard' => 'read'],
        ]);
        $financeRole = PortalRole::factory()->create([
            'name' => 'Finance viewer',
            'permissions' => ['accounting' => 'read'],
        ]);
        $user->update(['is_active' => false]);
        $password = $user->password;

        $this->actingAs($admin)->patch(route('admin.users.update', $user), [
            'roles' => [$viewerRole->id, $financeRole->id],
            'is_active' => true,
            'password' => 'different-password',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame([$viewerRole->id, $financeRole->id], $user->roleKeys());
        $this->assertFalse($user->is_active);
        $this->assertSame($password, $user->password);
        $this->assertFalse($user->can('manage-meds'));
        $this->actingAs($user)->get('/qr/meds')->assertRedirect('/login');
    }

    public function test_admin_as_an_additional_role_grants_user_management_until_removed(): void
    {
        $admin = $this->userWithRole('admin');
        $accountant = $this->userWithRole('accountant');
        $financeRole = PortalRole::factory()->create([
            'name' => 'Finance viewer',
            'permissions' => ['dashboard' => 'read'],
        ]);
        $update = route('admin.users.update', $accountant);

        $this->actingAs($admin)->patch($update, ['roles' => [$financeRole->id, 'admin']])->assertSessionHasNoErrors();
        $this->actingAs($accountant->refresh())->get('/admin/users')->assertOk();
        $this->assertTrue($accountant->can('manage-users'));

        $this->actingAs($admin)->patch($update, ['roles' => [$financeRole->id]])->assertSessionHasNoErrors();
        $this->actingAs($accountant->refresh())->get('/admin/users')->assertForbidden();
        $this->assertFalse($accountant->can('manage-users'));
    }

    public static function invalidRoles(): array
    {
        return [
            'empty' => [[], 'roles', 'Select at least one role.'],
            'single string' => ['admin', 'roles', 'The roles field must be an array.'],
            'unknown' => [['unknown'], 'roles.0', 'Choose a role from the list.'],
            'legacy built-in role' => [['staff'], 'roles.0', 'Choose a role from the list.'],
            'duplicate' => [['admin', 'admin'], 'roles.0', 'Choose each role only once.'],
        ];
    }

    #[DataProvider('invalidRoles')]
    public function test_invalid_roles_leave_access_unchanged(array|string $roles, string $field, string $message): void
    {
        $admin = $this->userWithRole('admin');
        $accountant = $this->userWithRole('accountant');

        $this->actingAs($admin)->patch(route('admin.users.update', $accountant), ['roles' => $roles])
            ->assertSessionHasErrors([$field => $message]);

        $this->assertSame(['accountant'], $accountant->refresh()->roleKeys());
    }
}
