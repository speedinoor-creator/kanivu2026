<?php

namespace Tests\Feature;

use App\Models\DonorReminder;
use App\Models\FoodSponsorship;
use App\Models\Page;
use App\Models\PortalRole;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalRoleTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function member(string $role): User
    {
        return User::factory()->create([
            'username' => fake()->unique()->userName(),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_an_administrator_can_finish_a_pending_roles_upgrade_without_changing_existing_users(): void
    {
        $admin = $this->member('admin');
        $staff = $this->member('staff');
        $staff->additional_roles = ['caretaker'];
        $staff->save();
        $migration = '2026_12_24_212559_create_portal_roles_table';
        Schema::drop('portal_roles');
        DB::table('migrations')->where('migration', $migration)->delete();

        $this->post(route('admin.roles.setup'))->assertRedirect(route('login'));
        $this->actingAs($staff)->post(route('admin.roles.setup'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()
            ->assertSee($staff->username)->assertSee('Set up roles')->assertDontSee('Manage Roles');
        $this->get(route('admin.roles.index'))->assertRedirect(route('admin.users.index'));
        $this->assertFalse(Schema::hasTable('portal_roles'));

        $this->post(route('admin.roles.setup'))->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Manage Roles')->assertDontSee('Set up roles');
        $role = PortalRole::factory()->create();
        $this->post(route('admin.roles.setup'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('portal_roles', ['id' => $role->id]);
        $this->assertSame(1, DB::table('migrations')->where('migration', $migration)->count());
        $this->assertSame(['staff', 'caretaker'], $staff->fresh()->roleKeys());
    }

    public function test_setup_can_add_the_missing_user_column_without_replacing_existing_roles(): void
    {
        $admin = $this->member('admin');
        $role = PortalRole::factory()->create();
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('additional_roles');
        });
        DB::table('migrations')->where('migration', '2026_12_21_140105_add_additional_roles_to_users_table')->delete();

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Set up roles');
        $this->post(route('admin.roles.setup'))->assertSessionHasNoErrors();
        $this->assertTrue(Schema::hasColumn('users', 'additional_roles'));
        $this->assertDatabaseHas('portal_roles', ['id' => $role->id]);
    }

    public function test_an_administrator_can_create_assign_and_revise_a_shared_role(): void
    {
        $admin = $this->member('admin');
        $first = $this->member('staff');
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Manage Roles');
        $this->get(route('admin.roles.index'))->assertOk()
            ->assertSee('Create Role')->assertSee('Read only')->assertSee('Full access');

        $this->post(route('admin.roles.store'), [
            'name' => 'Meal observers',
            'permissions' => ['dashboard' => 'read', 'food' => 'read', 'cms' => ''],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));

        $role = PortalRole::where('name', 'Meal observers')->firstOrFail();
        $this->assertSame(['dashboard' => 'read', 'food' => 'read'], $role->permissions);
        $this->get(route('admin.users.edit', $first))->assertOk()->assertSee('Meal observers')
            ->assertSee('Dashboard, Food & Reminders')->assertSee('Read only')->assertSee('Full access');
        $this->patch(route('admin.users.update', $first), ['roles' => [$role->id]])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.users.index'));
        $this->post(route('admin.users.store'), [
            'name' => 'Second observer',
            'username' => 'observer',
            'email' => 'observer@example.org',
            'password' => 'example-password',
            'roles' => [$role->id],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $second = User::where('username', 'observer')->firstOrFail();

        $this->actingAs($first->refresh())->get('/dashboard')->assertOk()
            ->assertSee('Meal observers')->assertSee('pending donor reminder')
            ->assertDontSee('Book a meal')->assertDontSee('Website Inquiries')->assertDontSee('QR Food Portal');
        $this->get('/admin/food')->assertOk()->assertSee('Read only')->assertDontSee('Save Sponsorship');
        $this->get('/admin/cms')->assertForbidden();
        $this->get('/qr/food')->assertForbidden();

        $this->actingAs($admin)->get(route('admin.roles.edit', $role))->assertOk()->assertSee('Meal observers');
        $this->patch(route('admin.roles.update', $role), [
            'name' => 'Meal coordinators',
            'permissions' => ['dashboard' => 'full', 'food' => 'full'],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.roles.index'));

        foreach ([$first, $second] as $user) {
            $this->actingAs($user->fresh())->get('/dashboard')->assertOk()
                ->assertSee('Meal coordinators')->assertSee('Book a meal')->assertDontSee('Record voucher');
            $this->get('/admin/food')->assertOk()->assertSee('Save Sponsorship');
        }
    }

    public function test_deleting_a_custom_role_cleans_up_user_assignments_and_preserves_other_roles(): void
    {
        $admin = $this->member('admin');
        $role = PortalRole::factory()->create(['permissions' => ['food' => 'full']]);
        $otherRole = PortalRole::factory()->create(['permissions' => ['dashboard' => 'read']]);

        $primaryAssignment = $this->member($role->id);
        $primaryAssignment->additional_roles = [$otherRole->id];
        $primaryAssignment->save();
        $additionalAssignment = $this->member('staff');
        $additionalAssignment->additional_roles = [$role->id, $otherRole->id];
        $additionalAssignment->save();
        $onlyAssignment = $this->member($role->id);

        $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('portal_roles', ['id' => $role->id]);
        $this->assertSame([$otherRole->id], $primaryAssignment->fresh()->roleKeys());
        $this->assertSame(['staff', $otherRole->id], $additionalAssignment->fresh()->roleKeys());
        $this->assertSame([], $onlyAssignment->fresh()->roleKeys());
        $this->assertSame('read', $primaryAssignment->fresh()->pageAccess('dashboard'));
        $this->assertSame('read', $additionalAssignment->fresh()->pageAccess('dashboard'));
    }

    public function test_food_readers_cannot_change_records_or_generated_reminders(): void
    {
        $this->freezeTime();
        $foodManager = PortalRole::factory()->create(['permissions' => ['food' => 'full']]);
        $this->actingAs($this->member($foodManager->id))->post('/food/sponsorships', [
            'sponsorship_date' => today()->subWeek()->toDateString(),
            'meal_type' => 'lunch',
            'donor_name' => 'Meal sponsor',
            'donor_phone' => '5555555555',
            'occasion' => 'birthday',
            'reminder_frequency' => 'weekly',
            'reminder_start_date' => today()->subWeek()->toDateString(),
            'reminder_end_date' => today()->toDateString(),
            'recurrence_weekdays' => [today()->dayOfWeek],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $sponsorship = FoodSponsorship::firstOrFail();
        $role = PortalRole::factory()->create(['permissions' => ['food' => 'read', 'qr-food' => 'read']]);
        $this->actingAs($this->member($role->id));

        $this->get('/admin/food')->assertOk()->assertDontSee('Add Standby Sponsor');
        $this->get('/qr/food')->assertOk()->assertSee('Jump to Date')->assertDontSee('Add Food Sponsorship');
        $this->get('/admin/food/print')->assertOk();
        $this->get('/admin/food/export')->assertOk();
        $this->post('/food/sponsorships')->assertForbidden();
        $this->post('/qr/food/sponsorships')->assertForbidden();
        $this->delete(route('food.sponsorships.destroy', $sponsorship))->assertForbidden();
        $this->assertModelExists($sponsorship);
        $this->assertDatabaseCount('donor_reminders', 2);

        $reminder = DonorReminder::firstOrFail();
        $this->patch(route('food.reminders.update', $reminder), ['status' => 'sent'])->assertForbidden();
        $this->patch(route('qr.food.reminders.update', $reminder), ['status' => 'sent'])->assertForbidden();
        $this->assertSame('pending', $reminder->fresh()->status);
    }

    public function test_a_qr_only_user_lands_on_their_first_allowed_page_and_can_book_without_admin_access(): void
    {
        $role = PortalRole::factory()->create(['permissions' => ['qr-food' => 'full']]);
        $member = $this->member($role->id);
        $this->post('/login', ['username' => $member->username, 'password' => 'password'])->assertRedirect('/qr/food');

        $this->get('/dashboard')->assertForbidden();
        $this->get('/admin/food')->assertForbidden();
        $this->get('/admin/food/export')->assertForbidden();
        $this->get('/qr/food')->assertOk()->assertSee(route('qr.food.sponsorships.store'))
            ->assertDontSee('Full Monthly Calendar')->assertDontSee('title="Dashboard"', false);
        $this->post('/food/sponsorships')->assertForbidden();
        $this->post('/qr/food/sponsorships', [
            'sponsorship_date' => '2026-12-25', 'meal_type' => 'lunch', 'occasion' => 'birthday',
            'donor_name' => 'QR donor', 'donor_phone' => '5555555555', 'reminder_frequency' => 'none',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('food_sponsorships', ['donor_name' => 'QR donor', 'created_by' => $member->id]);
    }

    public function test_read_only_modules_hide_mutations_and_reject_direct_writes(): void
    {
        $page = Page::create(['slug' => 'home', 'title' => 'Home', 'body' => 'Home page text']);
        $role = PortalRole::factory()->create(['permissions' => [
            'meds' => 'read', 'qr-meds' => 'read', 'cms' => 'read', 'accounting' => 'read', 'qr-codes' => 'read',
        ]]);
        $this->actingAs($this->member($role->id));

        $this->get('/admin/meds')->assertOk()->assertSee('Read only')->assertDontSee('Add Resident');
        $this->get('/qr/meds')->assertOk()->assertDontSee('Add New Medicine Schedule');
        $this->get('/admin/accounting')->assertOk()->assertDontSee('Record Transaction Voucher');
        $this->get('/admin/cms')->assertOk()->assertSee('Home page text')->assertSee('fieldset disabled')
            ->assertDontSee('Upload Image')->assertDontSee('Save section')->assertDontSee('New announcement');
        $this->get('/admin/qr-codes')->assertOk()->assertDontSee('Print / Save QR Posters');
        $this->post('/meds/residents')->assertForbidden();
        $this->post('/qr/meds/schedules')->assertForbidden();
        $this->post('/admin/accounting/transactions')->assertForbidden();
        $this->put(route('admin.cms.pages.update', $page))->assertForbidden();
        $this->post('/admin/cms/gallery')->assertForbidden();
        $this->assertSame('Home page text', $page->fresh()->body);
    }

    public function test_the_highest_grant_applies_to_each_page_and_revocation_does_not_leave_write_access(): void
    {
        $viewer = PortalRole::factory()->create(['permissions' => ['food' => 'read', 'accounting' => 'read']]);
        $editor = PortalRole::factory()->create(['permissions' => ['food' => 'full']]);
        $accountingManager = PortalRole::factory()->create(['permissions' => ['accounting' => 'full']]);
        $member = $this->member($viewer->id);
        $member->assignRoles([$viewer->id, $editor->id, $accountingManager->id]);
        $member->save();

        $this->assertTrue($member->can('manage-food'));
        $this->assertTrue($member->can('manage-accounting'));
        $this->assertFalse($member->can('view-qr-food'));
        $this->assertFalse($member->can('manage-users'));

        $this->actingAs($this->member('admin'))->patch(route('admin.roles.update', $editor), [
            'name' => $editor->name, 'permissions' => ['cms' => 'read'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($member->fresh())->get('/admin/food')->assertOk()->assertSee('Read only');
        $this->get('/admin/cms')->assertOk();
    }

    public function test_only_administrators_can_define_roles_even_with_full_access_to_every_page(): void
    {
        $role = PortalRole::factory()->create(['permissions' => array_fill_keys(array_keys(PortalRole::PAGES), 'full')]);
        $payload = ['name' => 'New role', 'permissions' => ['food' => 'full']];
        $this->get(route('admin.roles.index'))->assertRedirect('/login');
        $this->post(route('admin.roles.store'), $payload)->assertRedirect('/login');
        $this->actingAs($this->member($role->id))->get('/admin/users')->assertForbidden();
        $this->get(route('admin.roles.index'))->assertForbidden();
        $this->get(route('admin.roles.edit', $role))->assertForbidden();
        $this->post(route('admin.roles.store'), $payload)->assertForbidden();
        $this->patch(route('admin.roles.update', $role), $payload)->assertForbidden();
        $this->assertDatabaseCount('portal_roles', 1);
        $this->assertSame($role->name, $role->fresh()->name);
    }

    public static function invalidPermissions(): array
    {
        return [
            'reserved name' => ['administrator', ['food' => 'read'], 'name', 'Choose a different name from the built-in roles.'],
            'no pages' => ['Visitor', ['food' => ''], 'permissions', 'Give this role access to at least one page.'],
            'user management' => ['Visitor', ['users' => 'full'], 'permissions', 'Choose only the pages listed here.'],
            'unknown level' => ['Visitor', ['food' => 'write'], 'permissions.food', 'Choose Read only or Full access for each allowed page.'],
        ];
    }

    /** @param array<string, string> $permissions */
    #[DataProvider('invalidPermissions')]
    public function test_an_invalid_role_is_rejected(string $name, array $permissions, string $field, string $message): void
    {
        $this->actingAs($this->member('admin'))->post(route('admin.roles.store'), [
            'name' => $name, 'permissions' => $permissions,
        ])->assertSessionHasErrors([$field => $message]);

        $this->assertDatabaseCount('portal_roles', 0);
    }
}
