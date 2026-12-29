<?php

namespace Tests\Feature;

use App\Models\PortalRole;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentDirectoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function signIn(): void
    {
        $role = PortalRole::factory()->create([
            'permissions' => ['dashboard' => 'full', 'meds' => 'full', 'qr-meds' => 'full'],
        ]);
        $this->actingAs(User::factory()->create([
            'username' => 'caretaker', 'role' => $role->id, 'is_active' => true,
        ]));
    }

    private function addResident(string $name, string $room): Resident
    {
        $this->post(route('meds.residents.store'), [
            '_error_bag' => 'resident', 'full_name' => $name, 'room_number' => $room, 'gender' => 'female',
        ])->assertSessionHasNoErrors()->assertRedirect(route('meds.index', ['sort' => 'newest']));

        return Resident::where('full_name', $name)->firstOrFail();
    }

    public function test_add_medicine_action_links_to_schedule_form_with_the_resident_selected(): void
    {
        $this->signIn();
        $resident = $this->addResident('Schedule Target', 'Room 12');
        $residentListUrl = route('meds.index', ['resident_id' => $resident->id]);

        $this->get($residentListUrl)
            ->assertOk()
            ->assertSee($residentListUrl.'#add-schedule')
            ->assertSee('value="'.$resident->id.'" selected', false)
            ->assertSee('aria-label="Edit '.$resident->full_name.'"', false);
    }

    public function test_application_details_and_photo_are_saved_and_shown_in_the_directory(): void
    {
        $this->signIn();
        Storage::fake('public');

        $this->post(route('meds.residents.store'), [
            '_error_bag' => 'resident',
            'application_number' => 'KAN-2026-01',
            'photo' => UploadedFile::fake()->image('resident.jpg'),
            'full_name' => 'Sample Resident',
            'name_ml' => 'സാമ്പിൾ',
            'gender' => 'female',
            'address' => 'Resident address',
            'guardian_name' => 'Guardian Person',
            'guardian_relationship' => 'Daughter',
            'guardian_address' => 'Guardian address',
            'guardian_phone' => '1234567890',
            'occupation' => 'Teacher',
            'monthly_income' => '25000',
            'category' => 'അനാഥ',
            'health_conditions' => 'Needs daily care',
            'education' => 'Secondary',
            'identification_marks' => 'Small scar',
            'joining_reason' => 'Needs support',
            'declarant_name' => 'Declarant Person',
            'declaration_date' => '2026-12-25',
            'office_care_of' => 'Office note',
        ])->assertSessionHasNoErrors()->assertRedirect(route('meds.index', ['sort' => 'newest']));

        $resident = Resident::where('application_number', 'KAN-2026-01')->firstOrFail();
        Storage::disk('public')->assertExists($resident->photo_path);
        $this->assertSame('അനാഥ', $resident->category);
        $this->assertSame('Guardian Person', $resident->guardian_name);
        $this->assertSame('2026-12-25', $resident->declaration_date->toDateString());

        $this->get(route('meds.index'))->assertOk()
            ->assertSee('Sample Resident')
            ->assertSee('സാമ്പിൾ')
            ->assertSee('Guardian address')
            ->assertSee(Storage::disk('public')->url($resident->photo_path));
    }

    public function test_resident_edits_keep_the_existing_photo_or_replace_it_with_a_new_upload(): void
    {
        $this->signIn();
        Storage::fake('public');

        $this->post(route('meds.residents.store'), [
            '_error_bag' => 'resident',
            'photo' => UploadedFile::fake()->image('original.jpg'),
            'full_name' => 'Original Resident',
            'gender' => 'female',
        ])->assertSessionHasNoErrors();

        $resident = Resident::where('full_name', 'Original Resident')->firstOrFail();
        $originalPhotoPath = $resident->photo_path;
        $this->get(route('meds.index'))->assertOk()->assertSee('Edit');

        $residentData = [
            '_error_bag' => 'resident',
            '_resident_id' => $resident->id,
            'application_number' => 'KAN-EDIT-01',
            'full_name' => 'Updated Resident',
            'name_ml' => 'പുതുക്കിയ പേര്',
            'age' => 72,
            'gender' => 'female',
            'category' => 'Other',
            'address' => 'Updated address',
            'guardian_name' => 'Updated guardian',
            'guardian_relationship' => 'Son',
            'guardian_address' => 'Updated guardian address',
            'guardian_phone' => '0987654321',
            'occupation' => 'Caregiver',
            'monthly_income' => '30000',
            'health_conditions' => 'Updated condition',
            'education' => 'Higher secondary',
            'identification_marks' => 'Updated mark',
            'joining_reason' => 'Updated reason',
            'declarant_name' => 'Updated declarant',
            'declaration_date' => '2026-12-24',
            'office_care_of' => 'Updated office note',
        ];

        $this->put(route('meds.residents.update', $resident), $residentData)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('meds.index'));

        $resident->refresh();
        $this->assertSame('Updated Resident', $resident->full_name);
        $this->assertSame('Updated guardian', $resident->guardian_name);
        $this->assertSame($originalPhotoPath, $resident->photo_path);
        Storage::disk('public')->assertExists($originalPhotoPath);

        $this->put(route('meds.residents.update', $resident), [
            ...$residentData,
            'photo' => UploadedFile::fake()->image('replacement.jpg'),
        ])->assertSessionHasNoErrors();

        $resident->refresh();
        $this->assertNotSame($originalPhotoPath, $resident->photo_path);
        Storage::disk('public')->assertMissing($originalPhotoPath);
        Storage::disk('public')->assertExists($resident->photo_path);
    }

    public function test_directory_pages_and_search_do_not_limit_the_schedule_options(): void
    {
        $this->signIn();
        foreach (range(1, 11) as $number) {
            $this->addResident(sprintf('Resident %02d', $number), 'East');
        }
        $inactive = $this->addResident('Inactive resident', 'West');
        $this->patch(route('meds.residents.toggle', $inactive))->assertRedirect();

        $this->get('/admin/meds')->assertOk()->assertSee('12')->assertSee('<dialog id="add-resident"', false)
            ->assertSee('<dialog id="add-schedule"', false);
        $response = $this->get('/admin/meds?search=East&sort=name_desc&page=2')->assertOk();
        $page = $response->viewData('residents');
        $this->assertSame(11, $page->total());
        $this->assertSame(['Resident 01'], $page->pluck('full_name')->all());
        $this->assertStringContainsString('search=East', $page->previousPageUrl());
        $this->assertStringContainsString('sort=name_desc', $page->previousPageUrl());
        $this->assertStringEndsWith('#residents', $page->previousPageUrl());
        $response->assertSee('Resident 11 (East)')->assertDontSee('Inactive resident (West)');

        $this->get('/admin/meds?status=inactive')->assertOk()->assertSee('Reactivate');
        $matches = $this->get('/admin/meds?search=Resident+04&status=active')->assertOk()->viewData('residents');
        $this->assertSame(['Resident 04'], $matches->pluck('full_name')->all());
        $this->get('/admin/meds?search=missing')->assertOk()->assertSee('No residents found');
    }

    public function test_a_new_schedule_is_shown_under_the_selected_resident(): void
    {
        $this->signIn();
        $resident = $this->addResident('Sample resident', 'East');
        $resident->update(['application_number' => 'REG-100']);
        $this->post(route('meds.schedules.store'), [
            '_error_bag' => 'schedule', 'resident_id' => $resident->id, 'medicine_name' => 'Test item',
            'administration_times' => ['08:00', '18:30'],
            'dosages' => ['1', '1/2'], 'meal_relations' => ['before_food', 'after_food'],
            'start_date' => '2026-01-01', 'frequency' => 'weekly', 'days_of_week' => ['mon', 'fri'],
        ])->assertSessionHasNoErrors()->assertSessionHas('open_resident', $resident->id)->assertRedirect();

        $this->assertCount(2, $resident->medicineSchedules);
        $this->assertSame(
            ['1', '1/2'],
            $resident->medicineSchedules()->orderBy('administration_time')->pluck('dosage')->all()
        );
        $this->assertSame(
            ['before_food', 'after_food'],
            $resident->medicineSchedules()->orderBy('administration_time')->pluck('meal_relation')->all()
        );
        $this->get(route('meds.index'))->assertOk()->assertSee('<details class="group" open', false)
            ->assertSee('Reg. No. REG-100')->assertSee('REG-100 - Sample resident (East)')
            ->assertSee('REG-100 - Sample resident')
            ->assertSee('2 schedules')->assertSee('Test item')->assertSee('1')->assertSee('1/2');

        $morningSchedule = $resident->medicineSchedules()->orderBy('administration_time')->firstOrFail();
        $this->put(route('meds.schedules.update', $morningSchedule), [
            'medicine_name' => 'Test item',
            'dosage' => '0.5',
            'administration_time' => '08:00',
            'meal_relation' => 'after_food',
        ])->assertSessionHasNoErrors();
        $this->assertSame('0.5', $morningSchedule->fresh()->dosage);
    }

    public function test_save_and_add_more_reopens_a_clean_schedule_form_for_the_same_resident(): void
    {
        $this->signIn();
        $resident = $this->addResident('Repeat schedule resident', 'West');
        $residentUrl = route('meds.index', ['resident_id' => $resident->id]);

        $this->post(route('meds.schedules.store'), [
            'resident_id' => $resident->id,
            'medicine_name' => 'First medicine',
            'administration_times' => ['08:00'],
            'dosages' => ['1'],
            'meal_relations' => ['before_food'],
            'start_date' => today()->toDateString(),
            'action' => 'save_and_add_more',
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Daily schedule saved for First medicine (1 time slot). Ready to add another medicine for this resident.')
            ->assertRedirect($residentUrl.'#add-schedule');

        $this->assertDatabaseHas('medicine_schedules', [
            'resident_id' => $resident->id,
            'medicine_name' => 'First medicine',
        ]);
        $this->get($residentUrl)->assertOk()
            ->assertSee('value="'.$resident->id.'" selected', false)
            ->assertSee('name="medicine_name" value=""', false);
    }

    public function test_dose_corrections_reuse_the_daily_log_and_repeated_clicks_preserve_the_time(): void
    {
        $this->travelTo(today()->setTime(9, 0));
        $this->signIn();
        $resident = $this->addResident('Sample resident', 'East');
        $resident->update(['application_number' => 'REG-200']);
        $this->post(route('meds.schedules.store'), [
            'resident_id' => $resident->id, 'medicine_name' => 'Test item',
            'administration_times' => ['09:00'], 'dosages' => ['Test dose'], 'meal_relations' => ['after_food'],
            'start_date' => today()->toDateString(),
        ])->assertSessionHasNoErrors();

        $schedule = $resident->medicineSchedules()->sole();
        $qrLog = route('qr.meds.schedules.log', $schedule);
        $this->from(route('qr.meds'))->post($qrLog, ['status' => 'given'])->assertRedirect(route('qr.meds'));
        $log = $schedule->logs()->sole();
        $this->assertSame('given', $log->status);

        $this->travel(5)->minutes();
        $this->post($qrLog, ['status' => 'given'])->assertRedirect();
        $this->assertTrue($log->administered_at->equalTo($log->fresh()->administered_at));

        $this->post($qrLog, ['status' => 'skipped'])->assertRedirect();
        $this->assertSame('skipped', $log->refresh()->status);
        $this->get(route('qr.meds'))->assertOk()
            ->assertSee('REG-200 - Sample resident (East)')
            ->assertSee('REG-200 - Sample resident')
            ->assertSee('SKIPPED at 09:05 AM');

        $this->post(route('meds.schedules.log', $schedule), ['status' => 'given'])->assertRedirect();
        $this->assertSame('given', $log->refresh()->status);
        $this->assertSame(1, $schedule->logs()->count());

        $this->travel(1)->day();
        $this->post($qrLog, ['status' => 'skipped'])->assertRedirect();
        $this->assertSame('skipped', $schedule->logs()->forDate(today()->toDateString())->sole()->status);
        $this->assertSame('given', $log->refresh()->status);
    }

    public function test_validation_reopens_the_correct_dialog_with_entered_values(): void
    {
        $this->signIn();
        $this->from(route('meds.index'))->post(route('meds.residents.store'), [
            '_error_bag' => 'resident', 'full_name' => 'Keep this name', 'gender' => 'female', 'age' => 150,
        ])->assertSessionHasErrorsIn('resident', 'age');
        $this->withCookie(session()->getName(), session()->getId())->get(route('meds.index'))->assertOk()->assertSee('value="Keep this name"', false)
            ->assertSeeInOrder(['id="add-resident"', 'x-init="$nextTick(() => $el.showModal())"', 'id="add-schedule"'], false);
        $this->assertDatabaseCount('residents', 0);

        $resident = $this->addResident('Example resident', 'North');
        $this->from(route('meds.index'))->post(route('meds.schedules.store'), [
            '_error_bag' => 'schedule', 'resident_id' => $resident->id, 'medicine_name' => 'Keep this item',
            'administration_times' => ['08:00'], 'dosages' => [''], 'meal_relations' => ['before_food'],
        ])->assertSessionHasErrorsIn('schedule', 'dosages.0');
        $this->withCookie(session()->getName(), session()->getId())->get(route('meds.index'))->assertOk()
            ->assertSeeInOrder(['id="add-schedule"', 'x-init="$nextTick(() => $el.showModal())"', 'value="Keep this item"'], false);
        $this->assertDatabaseCount('medicine_schedules', 0);
    }

    public function test_duplicate_schedule_times_have_a_clear_validation_message(): void
    {
        $this->signIn();
        $resident = $this->addResident('Duplicate time resident', 'East');

        $this->from(route('meds.index'))->post(route('meds.schedules.store'), [
            '_error_bag' => 'schedule',
            'resident_id' => $resident->id,
            'medicine_name' => 'Test item',
            'administration_times' => ['08:00', '08:00'],
            'dosages' => ['1', '1'],
            'meal_relations' => ['before_food', 'after_food'],
            'start_date' => today()->toDateString(),
        ])->assertSessionHasErrorsIn('schedule', 'administration_times.1');

        $this->assertSame(
            'Each schedule slot must have a different time. You cannot add the same medicine twice at the same time.',
            session('errors')->getBag('schedule')->first('administration_times.1')
        );
        $this->assertDatabaseCount('medicine_schedules', 0);
    }
}
