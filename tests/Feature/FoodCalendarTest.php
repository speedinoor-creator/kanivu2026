<?php

namespace Tests\Feature;

use App\Models\DonorReminder;
use App\Models\FoodSponsorship;
use App\Models\PortalRole;
use App\Models\StandbyDonor;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FoodCalendarTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function member(string $role = 'staff'): User
    {
        if ($role === 'staff') {
            $role = PortalRole::factory()->create([
                'permissions' => ['dashboard' => 'full', 'food' => 'full', 'qr-food' => 'full'],
            ])->id;
        }

        return User::factory()->create(['username' => fake()->unique()->userName(), 'role' => $role, 'is_active' => true]);
    }

    /** @return array<string, string> */
    private function booking(): array
    {
        return [
            'sponsorship_date' => '2026-12-24',
            'meal_type' => 'breakfast',
            'donor_name' => 'Nisha & Vivek',
            'donor_phone' => '5555555555',
            'donor_email' => 'breakfast@example.org',
            'amount_rupees' => '1250.25',
            'occasion' => 'birthday',
            'occasion_person_name' => 'Meera',
            'remarks' => 'Call before 8 AM',
            'reminder_frequency' => 'none',
        ];
    }

    private function addStandby(): StandbyDonor
    {
        $this->post(route('food.standby.store'), [
            'donor_name' => 'Standby donor', 'donor_phone' => '5555555555', 'preferred_meal' => 'breakfast',
        ])->assertSessionHasNoErrors()->assertRedirect();

        return StandbyDonor::firstOrFail();
    }

    public function test_the_calendar_shows_each_days_donors_including_adjacent_month_dates(): void
    {
        $this->actingAs($this->member());
        $this->post(route('food.sponsorships.store'), $this->booking())->assertSessionHasNoErrors();
        $this->post(route('food.sponsorships.store'), [
            'meal_type' => 'lunch', 'donor_name' => 'Lunch donor',
        ] + $this->booking())->assertSessionHasNoErrors();
        $this->post(route('food.sponsorships.store'), [
            'sponsorship_date' => '2027-01-01', 'donor_name' => 'New year donor',
        ] + $this->booking())->assertSessionHasNoErrors();

        $this->get('/admin/food?month=2026-12')->assertOk()
            ->assertSee('View donors for 24 December 2026, 2 bookings')
            ->assertSeeInOrder([
                'Thursday, 24 December 2026', 'Nisha & Vivek', '5555555555', 'breakfast@example.org',
                '₹1,250.25', 'Meera', 'Call before 8 AM', 'Lunch donor',
                'Friday, 25 December 2026', 'No meal sponsorships booked for this date.',
                'Friday, 1 January 2027', 'New year donor', 'Sponsorships in December 2026', '2 record(s)',
            ])
            ->assertSee(route('food.sponsorships.edit', FoodSponsorship::firstOrFail()));
    }

    public function test_a_manager_can_delete_one_sponsorship_and_preserve_the_filtered_view(): void
    {
        $this->actingAs($this->member());
        $this->post(route('food.sponsorships.store'), $this->booking())->assertSessionHasNoErrors();
        $booking = FoodSponsorship::firstOrFail();

        $this->delete(route('food.sponsorships.destroy', $booking), [
            'month' => '2026-12',
            'search' => 'Nisha',
            'scope' => 'month',
            'sort' => 'date_desc',
            'page' => '2',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('food.index', [
                'month' => '2026-12',
                'search' => 'Nisha',
                'scope' => 'month',
                'sort' => 'date_desc',
                'page' => '2',
            ]).'#sponsorships')
            ->assertSessionHas('status', 'Food sponsorship entry removed.');

        $this->assertDatabaseMissing('food_sponsorships', ['id' => $booking->id]);
    }

    public function test_invalid_booking_returns_to_the_dialog_with_the_donor_and_schedule(): void
    {
        $this->actingAs($this->member())->from(route('food.index'))->post(route('food.sponsorships.store'), [
            'booking_type' => 'weekly_pattern',
            'repeat_count' => 5,
        ] + $this->booking())->assertSessionHasErrors('repeat_weekdays');

        $this->withCookie(session()->getName(), session()->getId())->get(route('food.index'))->assertOk()
            ->assertSeeInOrder([
                'aria-controls="book-meal"',
                '<dialog id="book-meal"',
                'Select at least one day of the week.',
                'value="weekly_pattern" selected',
                'value="Nisha &amp; Vivek"',
                'Book All Matching Dates',
                '</dialog>',
            ], false);
        $this->assertDatabaseCount('food_sponsorships', 0);
    }

    public function test_editing_one_booking_moves_it_to_the_new_date_and_preserves_the_rest_of_the_series(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01'));
        $creator = $this->member();
        $this->actingAs($creator)->post(route('food.sponsorships.store'), [
            'booking_type' => 'range', 'repeat_count' => 2, 'reminder_frequency' => 'monthly',
            'reminder_start_date' => '2026-12-24', 'reminder_end_date' => '2027-02-24',
            'recurrence_day' => 24,
        ] + $this->booking())->assertSessionHasNoErrors();
        $booking = FoodSponsorship::firstOrFail();
        $handledReminder = DonorReminder::where('food_sponsorship_id', $booking->id)->orderBy('due_date')->firstOrFail();
        $handledReminder->update(['status' => 'sent']);
        $other = FoodSponsorship::whereDate('sponsorship_date', '2026-12-25')->firstOrFail();
        $editor = $this->member('admin');

        $this->actingAs($editor)->get(route('food.sponsorships.edit', $booking))->assertOk()
            ->assertSee('Nisha & Vivek')->assertSee('1250.25')->assertSee('value="2027-02-24"', false)
            ->assertSee('value="range" selected', false)
            ->assertSee('name="repeat_count"', false)
            ->assertSee('value="2" x-model.number="repeatCount"', false)
            ->assertSee('Recurring edits reuse matching dates in this series when possible; dates outside the selected schedule remain unchanged.');

        $this->patch(route('food.sponsorships.update', $booking), [
            'sponsorship_date' => '2027-01-31', 'meal_type' => 'dinner', 'donor_name' => 'Updated sponsor',
            'donor_phone' => '5555551234', 'donor_email' => '', 'amount_rupees' => '975.05',
            'occasion' => 'memorial', 'occasion_person_name' => 'Anil', 'remarks' => 'Evening',
            'reminder_frequency' => 'monthly', 'reminder_start_date' => '2027-01-31',
            'reminder_end_date' => '2027-02-28', 'recurrence_day' => 31,
            'batch_group_id' => null, 'created_by' => $editor->id, 'status' => 'cancelled',
        ])->assertSessionHasNoErrors()->assertRedirect(route('food.index', ['month' => '2027-01']))
            ->assertSessionHas('updated_day', '2027-01-31');

        $this->assertDatabaseCount('food_sponsorships', 2);
        $this->assertDatabaseHas('food_sponsorships', [
            'id' => $booking->id, 'meal_type' => 'dinner', 'donor_name' => 'Updated sponsor',
            'donor_phone' => '5555551234', 'donor_email' => null, 'amount_paise' => 97505,
            'occasion' => 'memorial', 'occasion_person_name' => 'Anil', 'remarks' => 'Evening',
            'batch_group_id' => $other->batch_group_id, 'created_by' => $creator->id, 'status' => 'confirmed',
        ]);
        $this->assertSame('2027-01-31', $booking->refresh()->sponsorship_date->toDateString());
        $this->assertSame(
            ['2027-01-31', '2027-02-28'],
            DonorReminder::where('food_sponsorship_id', $booking->id)->pending()->orderBy('due_date')->pluck('due_date')->map(fn ($date): string => Carbon::parse($date)->toDateString())->all(),
        );
        $this->assertSame('sent', $handledReminder->fresh()->status);
        $this->assertSame('Nisha & Vivek', $other->refresh()->donor_name);
        $this->assertDatabaseMissing('donor_reminders', ['food_sponsorship_id' => $other->id]);
        $this->get('/admin/food?month=2027-01')->assertOk()->assertSee('Sponsorship updated.')->assertSee('Updated sponsor');
    }

    public function test_editing_a_single_booking_updates_only_that_row(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), $this->booking())
            ->assertSessionHasNoErrors();
        $booking = FoodSponsorship::firstOrFail();

        $this->patch(route('food.sponsorships.update', $booking), [
            'booking_type' => 'single',
            'sponsorship_date' => '2026-12-25',
            'meal_type' => 'lunch',
        ] + $this->booking())->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertDatabaseCount('food_sponsorships', 1);
        $this->assertSame('2026-12-25', $booking->sponsorship_date->toDateString());
        $this->assertSame('single', $booking->booking_type);
        $this->assertNull($booking->booking_rule);
        $this->assertNull($booking->batch_group_id);
    }

    public function test_editing_a_booking_can_create_and_prefill_a_monthly_schedule(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), $this->booking())
            ->assertSessionHasNoErrors();
        $booking = FoodSponsorship::firstOrFail();

        $this->patch(route('food.sponsorships.update', $booking), [
            'booking_type' => 'monthly',
            'sponsorship_date' => '2027-01-31',
            'repeat_count' => 3,
            'repeat_days' => ['30', '31'],
            'meal_type' => 'dinner',
        ] + $this->booking())->assertSessionHasNoErrors();

        $rows = FoodSponsorship::orderBy('sponsorship_date')->get();
        $this->assertSame(
            ['2027-01-31', '2027-03-30', '2027-03-31'],
            $rows->map(fn (FoodSponsorship $row): string => $row->sponsorship_date->toDateString())->all()
        );
        $this->assertCount(1, $rows->unique('batch_group_id'));
        $this->assertSame([
            'repeat_count' => 3,
            'repeat_weekdays' => [],
            'repeat_days' => [30, 31],
        ], $rows->first()->booking_rule);
        $this->assertSame('Nisha & Vivek', $rows->last()->donor_name);
        $this->assertSame('dinner', $rows->last()->meal_type);

        $this->get(route('food.sponsorships.edit', $rows->first()))->assertOk()
            ->assertSee('value="monthly" selected', false)
            ->assertSee('value="2027-01-31"', false)
            ->assertSee('value="30" x-model.number="monthDays" checked', false)
            ->assertSee('value="31" x-model.number="monthDays" checked', false)
            ->assertSee('value="dinner" selected', false);
    }

    public function test_editing_a_recurring_booking_reuses_matching_rows_in_its_existing_series(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), [
            'booking_type' => 'range',
            'repeat_count' => 3,
        ] + $this->booking())->assertSessionHasNoErrors();
        $booking = FoodSponsorship::orderBy('sponsorship_date')->firstOrFail();

        $this->patch(route('food.sponsorships.update', $booking), [
            'booking_type' => 'range',
            'sponsorship_date' => '2026-12-24',
            'repeat_count' => 3,
            'donor_name' => 'Updated series donor',
        ] + $this->booking())->assertSessionHasNoErrors();

        $rows = FoodSponsorship::orderBy('sponsorship_date')->get();
        $this->assertCount(3, $rows);
        $this->assertSame(
            ['2026-12-24', '2026-12-25', '2026-12-26'],
            $rows->map(fn (FoodSponsorship $row): string => $row->sponsorship_date->toDateString())->all()
        );
        $this->assertSame(['Updated series donor'], $rows->pluck('donor_name')->unique()->all());
        $this->assertCount(1, $rows->pluck('batch_group_id')->unique());
    }

    public function test_editing_a_booking_can_create_a_yearly_schedule_and_conflicts_roll_back(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), [
            'sponsorship_date' => '2024-02-29',
        ] + $this->booking())->assertSessionHasNoErrors();
        $booking = FoodSponsorship::firstOrFail();

        $this->patch(route('food.sponsorships.update', $booking), [
            'booking_type' => 'yearly',
            'sponsorship_date' => '2024-02-29',
            'repeat_count' => 5,
        ] + $this->booking())->assertSessionHasNoErrors();

        $rows = FoodSponsorship::orderBy('sponsorship_date')->get();
        $this->assertSame(
            ['2024-02-29', '2028-02-29'],
            $rows->map(fn (FoodSponsorship $row): string => $row->sponsorship_date->toDateString())->all()
        );
        $this->assertSame(5, $rows->first()->booking_rule['repeat_count']);

        FoodSponsorship::create([
            'sponsorship_date' => '2024-03-01',
            'meal_type' => 'breakfast',
            'donor_name' => 'Another donor',
            'donor_phone' => '5555551111',
            'occasion' => 'other',
            'amount_paise' => 100000,
            'status' => 'confirmed',
            'booking_type' => 'single',
        ]);

        $this->patch(route('food.sponsorships.update', $rows->first()), [
            'booking_type' => 'range',
            'sponsorship_date' => '2024-02-29',
            'repeat_count' => 3,
            'meal_type' => 'breakfast',
        ] + $this->booking())->assertSessionHasErrors([
            'sponsorship_date' => 'The selected meal slot is already booked on: 01 Mar 2024. Choose a different date or meal slot.',
        ]);

        $this->assertDatabaseCount('food_sponsorships', 3);
        $this->assertSame('2024-02-29', $rows->first()->fresh()->sponsorship_date->toDateString());
        $this->assertSame('yearly', $rows->first()->fresh()->booking_type);
    }

    public function test_tea_and_snacks_weekly_reminders_generate_each_selected_weekday_in_range(): void
    {
        $this->actingAs($this->member());
        $request = [
            'sponsorship_date' => '2026-12-25',
            'meal_type' => 'tea_snacks',
            'reminder_frequency' => 'weekly',
            'reminder_start_date' => '2026-12-25',
            'reminder_end_date' => '2027-01-04',
        ] + $this->booking();

        $this->post(route('food.sponsorships.store'), $request)
            ->assertSessionHasErrors('recurrence_weekdays');
        $this->assertDatabaseCount('food_sponsorships', 0);

        $this->post(route('food.sponsorships.store'), $request + ['recurrence_weekdays' => [1, 3]])
            ->assertSessionHasNoErrors();

        $sponsorship = FoodSponsorship::firstOrFail();
        $this->assertSame('tea_snacks', $sponsorship->meal_type);
        $reminders = DonorReminder::where('food_sponsorship_id', $sponsorship->id)->orderBy('due_date')->get();
        $this->assertSame(['2026-12-28', '2026-12-30', '2027-01-04'], $reminders->map(fn (DonorReminder $reminder): string => $reminder->due_date->toDateString())->all());
        $this->assertSame([1, 3], $reminders->first()->recurrence_weekdays);
        $this->assertSame('tea_snacks', $reminders->first()->meal_slot);
        $this->assertSame('Weekly on Monday, Wednesday', $reminders->first()->scheduleLabel());
        $this->assertSame('Tea & Snacks', $sponsorship->mealTypeLabel());

        $this->get(route('food.sponsorships.edit', $sponsorship))->assertOk()
            ->assertSee('value="1" checked', false)
            ->assertSee('value="3" checked', false)
            ->assertSee('Tea & Snacks');
    }

    public function test_monthly_day_of_month_survives_short_months_and_prefills_on_edit(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01'));
        $this->actingAs($this->member());
        $this->post(route('food.sponsorships.store'), [
            'sponsorship_date' => '2027-01-31',
            'reminder_frequency' => 'monthly',
            'reminder_start_date' => '2027-01-31',
            'reminder_end_date' => '2027-02-28',
            'recurrence_day' => 31,
        ] + $this->booking())->assertSessionHasNoErrors();

        $sponsorship = FoodSponsorship::firstOrFail();
        $reminders = DonorReminder::where('food_sponsorship_id', $sponsorship->id)->orderBy('due_date')->get();
        $this->assertSame([31, 31], $reminders->pluck('recurrence_day')->all());
        $this->assertSame(['2027-01-31', '2027-02-28'], $reminders->map(fn (DonorReminder $reminder): string => $reminder->due_date->toDateString())->all());
        $this->get(route('food.sponsorships.edit', $sponsorship))->assertOk()
            ->assertSee('value="31" selected', false);

        $this->travelTo(Carbon::parse('2027-02-28 12:00'));
        $this->assertDatabaseCount('donor_reminders', 2);
    }

    public function test_yearly_reminders_recur_from_saved_month_and_day_without_a_form_year(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01'));
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), [
            'sponsorship_date' => '2026-12-24',
            'reminder_frequency' => 'yearly',
            'reminder_start_date' => '2026-12-24',
            'reminder_end_date' => '2028-12-25',
            'recurrence_month' => 12,
            'recurrence_day' => 25,
        ] + $this->booking())->assertSessionHasNoErrors();

        $sponsorship = FoodSponsorship::firstOrFail();
        $reminders = DonorReminder::where('food_sponsorship_id', $sponsorship->id)->orderBy('due_date')->get();
        $this->assertSame([12, 12, 12], $reminders->pluck('recurrence_month')->all());
        $this->assertSame(['2026-12-25', '2027-12-25', '2028-12-25'], $reminders->map(fn (DonorReminder $reminder): string => $reminder->due_date->toDateString())->all());
        $this->get(route('food.sponsorships.edit', $sponsorship))->assertOk()
            ->assertSee('value="12" selected', false)
            ->assertSee('value="25" selected', false)
            ->assertSee('value="2028-12-25"', false);
    }

    public function test_standby_edits_preserve_existing_assignments_and_paused_status(): void
    {
        $this->actingAs($this->member());
        $donor = $this->addStandby();
        $this->post(route('food.standby.assign', $donor), [
            'sponsorship_date' => '2026-12-24', 'meal_type' => 'breakfast',
        ])->assertSessionHasNoErrors();
        $this->patch(route('food.standby.toggle', $donor))->assertRedirect();
        $this->get(route('food.standby.edit', $donor))->assertOk()->assertSee('Standby donor');
        $this->patch(route('food.standby.update', ['standbyDonor' => $donor, 'month' => '2026-12']), [
            'donor_name' => 'New contact', 'donor_phone' => '5555551234', 'donor_email' => 'new@example.org',
            'preferred_meal' => 'dinner', 'notes' => 'Call after 5 PM', 'is_active' => true,
        ])->assertSessionHasNoErrors()->assertRedirect(route('food.index', ['month' => '2026-12']));

        $this->assertDatabaseHas('standby_donors', [
            'id' => $donor->id, 'donor_name' => 'New contact', 'donor_phone' => '5555551234',
            'donor_email' => 'new@example.org', 'preferred_meal' => 'dinner', 'notes' => 'Call after 5 PM', 'is_active' => false,
        ]);
        $this->assertDatabaseHas('food_sponsorships', ['donor_name' => 'Standby donor', 'donor_phone' => '5555555555']);
    }

    public function test_food_readers_can_see_details_but_cannot_edit_even_with_full_qr_access(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), $this->booking())->assertSessionHasNoErrors();
        $booking = FoodSponsorship::firstOrFail();
        $standby = $this->addStandby();
        $role = PortalRole::factory()->create(['permissions' => ['food' => 'read', 'qr-food' => 'full']]);
        $this->actingAs($this->member($role->id))->get('/admin/food?month=2026-12')->assertOk()
            ->assertSee('Call before 8 AM')->assertDontSee(route('food.sponsorships.edit', $booking))
            ->assertDontSee(route('food.standby.edit', $standby))
            ->assertDontSee('id="book-meal"', false);
        $this->get(route('food.sponsorships.edit', $booking))->assertForbidden();
        $this->patch(route('food.sponsorships.update', $booking), ['donor_name' => 'Changed'] + $this->booking())->assertForbidden();
        $this->get(route('food.standby.edit', $standby))->assertForbidden();
        $this->patch(route('food.standby.update', $standby), ['preferred_meal' => 'dinner'] + $this->booking())->assertForbidden();
        $this->assertSame('Nisha & Vivek', $booking->fresh()->donor_name);
        $this->assertSame('Standby donor', $standby->fresh()->donor_name);
    }

    public function test_invalid_dates_amounts_and_contact_details_do_not_overwrite_bookings(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), $this->booking())->assertSessionHasNoErrors();
        $booking = FoodSponsorship::firstOrFail();
        $this->patch(route('food.sponsorships.update', $booking), [
            'donor_name' => 'Changed', 'sponsorship_date' => '2026-02-30', 'amount_rupees' => '75.005',
            'donor_phone' => '', 'donor_email' => 'invalid',
        ] + $this->booking())->assertSessionHasErrors(['sponsorship_date', 'amount_rupees', 'donor_phone', 'donor_email']);
        $this->assertSame('Nisha & Vivek', $booking->fresh()->donor_name);
    }

    public function test_a_weekly_booking_can_cover_two_days_per_week_across_months(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), [
            'booking_type' => 'weekly_pattern', 'repeat_weekdays' => ['mon', 'thu'], 'repeat_count' => 2,
            'sponsorship_date' => '2026-12-28',
            'reminder_frequency' => 'yearly',
            'reminder_start_date' => '2027-01-01', 'reminder_end_date' => '2027-12-31',
            'recurrence_month' => 1, 'recurrence_day' => 1,
        ] + $this->booking())->assertSessionHasNoErrors()->assertRedirect(route('food.index', ['month' => '2026-12']));

        $rows = FoodSponsorship::orderBy('sponsorship_date')->get();
        $this->assertSame(['2026-12-28', '2026-12-31', '2027-01-04', '2027-01-07'],
            $rows->map(fn (FoodSponsorship $row): string => $row->sponsorship_date->toDateString())->all());
        $this->assertNotNull($rows->first()->batch_group_id);
        $this->assertCount(1, $rows->unique('batch_group_id'));
        $this->assertSame(500100, $rows->sum('amount_paise'));
        $this->assertDatabaseCount('donor_reminders', 1);
        $this->assertSame($rows->first()->id, DonorReminder::firstOrFail()->food_sponsorship_id);
        $this->get(route('food.sponsorships.edit', $rows->first()))->assertOk()
            ->assertSee('value="weekly_pattern" selected', false)
            ->assertSee('value="2" x-model.number="repeatCount"', false)
            ->assertSee('value="mon" x-model="weekdays" checked', false)
            ->assertSee('value="thu" x-model="weekdays" checked', false);

        $this->get('/admin/food?month=2027-01')->assertOk()
            ->assertSee('View donors for 4 January 2027, 1 booking')
            ->assertSee('View donors for 5 January 2027, 0 bookings')
            ->assertSee('View donors for 7 January 2027, 1 booking');
    }

    public function test_monthly_bookings_skip_unavailable_days_and_dates_before_the_start_date(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), [
            'booking_type' => 'monthly',
            'sponsorship_date' => '2027-01-31',
            'repeat_count' => 3,
            'repeat_days' => ['30', '31'],
            'meal_type' => 'dinner',
        ] + $this->booking())->assertSessionHasNoErrors();

        $this->assertSame(
            ['2027-01-31', '2027-03-30', '2027-03-31'],
            FoodSponsorship::orderBy('sponsorship_date')->pluck('sponsorship_date')
                ->map(fn ($date): string => Carbon::parse($date)->toDateString())->all()
        );
    }

    public function test_yearly_bookings_skip_february_29_in_non_leap_years(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), [
            'booking_type' => 'yearly',
            'sponsorship_date' => '2024-02-29',
            'repeat_count' => 5,
        ] + $this->booking())->assertSessionHasNoErrors();

        $this->assertSame(
            ['2024-02-29', '2028-02-29'],
            FoodSponsorship::orderBy('sponsorship_date')->pluck('sponsorship_date')
                ->map(fn ($date): string => Carbon::parse($date)->toDateString())->all()
        );
    }

    public function test_booking_conflicts_return_all_conflicting_dates_without_partial_inserts(): void
    {
        $this->actingAs($this->member());
        foreach (['2026-12-25', '2026-12-27'] as $date) {
            FoodSponsorship::create([
                'sponsorship_date' => $date,
                'meal_type' => 'breakfast',
                'donor_name' => 'Existing sponsor',
                'donor_phone' => '5555551111',
                'occasion' => 'other',
                'amount_paise' => 100000,
                'status' => 'confirmed',
                'booking_type' => 'single',
            ]);
        }

        $this->from(route('food.index'))->post(route('food.sponsorships.store'), [
            'booking_type' => 'range',
            'sponsorship_date' => '2026-12-24',
            'repeat_count' => 4,
            'meal_type' => 'breakfast',
        ] + $this->booking())->assertSessionHasErrors([
            'sponsorship_date' => 'The selected meal slot is already booked on: 25 Dec 2026, 27 Dec 2026. Choose a different date or meal slot.',
        ]);

        $this->assertDatabaseCount('food_sponsorships', 2);
    }

    public function test_the_qr_form_can_book_all_sundays_in_a_year_with_one_reminder_schedule(): void
    {
        $this->actingAs($this->member())->get('/qr/food')->assertOk()
            ->assertSee('Number of Weeks')->assertSee('repeat_weekdays[]')->assertSee('repeat_days[]')
            ->assertDontSee('name="end_date"', false);
        $this->post(route('qr.food.sponsorships.store'), [
            'booking_type' => 'weekly_pattern', 'repeat_weekdays' => ['sun'], 'repeat_count' => 52,
            'sponsorship_date' => '2027-01-01',
            'reminder_frequency' => 'yearly',
            'reminder_start_date' => '2027-01-01', 'reminder_end_date' => '2027-12-31',
            'recurrence_month' => 1, 'recurrence_day' => 1,
        ] + $this->booking())->assertSessionHasNoErrors()->assertRedirect(route('qr.food', ['date' => '2027-01-03']));

        $dates = FoodSponsorship::orderBy('sponsorship_date')->get();
        $this->assertCount(52, $dates);
        $this->assertTrue($dates->every(fn (FoodSponsorship $row): bool => $row->sponsorship_date->isSunday()));
        $this->assertSame('2027-12-26', $dates->last()->sponsorship_date->toDateString());
        $this->assertDatabaseCount('donor_reminders', 1);
        $this->get('/admin/food?month=2027-12&scope=all&sort=date_desc')->assertOk()
            ->assertSee('View donors for 26 December 2027, 1 booking')
            ->assertSee('52 record(s)');
    }

    public function test_a_full_month_remains_on_the_calendar_while_the_table_is_filtered_sorted_and_paginated(): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), [
            'booking_type' => 'range', 'sponsorship_date' => '2028-02-01', 'repeat_count' => 29,
        ] + $this->booking())->assertSessionHasNoErrors();
        $this->post(route('food.sponsorships.store'), [
            'sponsorship_date' => '2028-02-01', 'meal_type' => 'lunch', 'donor_name' => 'Another sponsor', 'amount_rupees' => '4000',
            'donor_phone' => '4444444444',
        ] + $this->booking())->assertSessionHasNoErrors();

        $response = $this->get('/admin/food?month=2028-02&search=Nisha&sort=date_desc&page=2');
        $response->assertOk()->assertSee('View donors for 1 February 2028, 2 bookings')
            ->assertSee('View donors for 29 February 2028, 1 booking');
        $page = $response->viewData('sponsorships');
        $this->assertSame(29, $page->total());
        $this->assertCount(10, $page);
        $this->assertSame('2028-02-19', $page->first()->sponsorship_date->toDateString());
        $this->assertStringContainsString('search=Nisha', $page->nextPageUrl());
        $this->assertStringContainsString('sort=date_desc', $page->nextPageUrl());
        $this->assertStringEndsWith('#sponsorships', $page->nextPageUrl());

        $byAmount = $this->get('/admin/food?month=2028-02&sort=amount_desc')->assertOk()->viewData('sponsorships');
        $this->assertSame('Another sponsor', $byAmount->first()->donor_name);
        $byPhone = $this->get('/admin/food?month=2028-02&search=44444')->assertOk()->viewData('sponsorships');
        $this->assertSame(1, $byPhone->total());
    }

    public static function invalidSchedules(): array
    {
        return [
            'missing weekdays' => [[], 'repeat_weekdays'],
            'duplicate weekday' => [['repeat_weekdays' => ['thu', 'thu']], 'repeat_weekdays.0'],
            'unknown weekday' => [['repeat_weekdays' => ['abc']], 'repeat_weekdays.0'],
            'no valid monthly dates' => [['booking_type' => 'monthly', 'repeat_count' => '1', 'repeat_days' => ['30', '31'], 'sponsorship_date' => '2026-02-01'], 'repeat_days'],
            'zero repeat count' => [['repeat_count' => '0'], 'repeat_count'],
            'too many bookings' => [['repeat_count' => '366', 'repeat_weekdays' => ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat']], 'repeat_count'],
        ];
    }

    /** @param array<string, string|list<string>> $input */
    #[DataProvider('invalidSchedules')]
    public function test_an_invalid_schedule_does_not_save_partial_bookings(array $input, string $field): void
    {
        $this->actingAs($this->member())->post(route('food.sponsorships.store'), $input + [
            'booking_type' => 'weekly_pattern', 'repeat_count' => 1,
        ] + $this->booking())->assertSessionHasErrors($field);
        $this->assertDatabaseCount('food_sponsorships', 0);
    }

    public function test_standby_donors_have_independent_search_order_and_pagination(): void
    {
        $this->actingAs($this->member());
        foreach (range(1, 11) as $number) {
            $this->post(route('food.standby.store'), [
                'donor_name' => sprintf('Family %02d', $number), 'donor_phone' => '5555555555', 'preferred_meal' => 'lunch',
            ])->assertSessionHasNoErrors();
        }
        $this->addStandby();

        $page = $this->get('/admin/food?standby_search=Family&standby_sort=desc&standby_page=2')
            ->assertOk()->viewData('standbyDonors');
        $this->assertSame(11, $page->total());
        $this->assertSame('Family 01', $page->first()->donor_name);
        $this->assertStringEndsWith('#standby-donors', $page->previousPageUrl());
    }
}
