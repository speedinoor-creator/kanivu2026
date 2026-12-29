<?php

namespace Tests\Feature;

use App\Models\DonorReminder;
use App\Models\FoodSponsorship;
use App\Models\Inquiry;
use App\Models\Ledger;
use App\Models\LedgerTransaction;
use App\Models\MedicineLog;
use App\Models\MedicineSchedule;
use App\Models\PortalRole;
use App\Models\Resident;
use App\Models\StandbyDonor;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KanivuTrustApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->assignCustomRole('staff', 'Food operations', [
            'dashboard' => 'full', 'food' => 'full', 'qr-food' => 'full', 'cms' => 'full', 'qr-codes' => 'full',
        ]);
        $this->assignCustomRole('caretaker', 'Resident care', [
            'dashboard' => 'full', 'meds' => 'full', 'qr-meds' => 'full', 'qr-codes' => 'full',
        ]);
        $this->assignCustomRole('accountant', 'Finance', [
            'dashboard' => 'full', 'accounting' => 'full',
        ]);
    }

    /** @param array<string, string> $permissions */
    private function assignCustomRole(string $username, string $name, array $permissions): void
    {
        $role = PortalRole::create(['name' => $name, 'permissions' => $permissions]);
        $user = User::where('username', $username)->firstOrFail();
        $user->assignRoles([$role->id]);
        $user->save();
    }

    public function test_all_five_public_pages_render_and_contact_inquiry_persists(): void
    {
        foreach (['/', '/about', '/services', '/gallery', '/contact'] as $uri) {
            $this->get($uri)->assertOk();
        }

        $response = $this->post('/contact', [
            'name' => 'Devika Menon',
            'phone' => '+91 98470 00112',
            'email' => 'devika@example.com',
            'inquiry_type' => 'food_sponsorship',
            'subject' => 'Sponsor lunch next Sunday',
            'message' => 'We would like to sponsor Sunday Annadanam.',
        ]);

        $response->assertRedirect('/contact');
        $this->assertDatabaseHas(Inquiry::class, [
            'name' => 'Devika Menon',
            'subject' => 'Sponsor lunch next Sunday',
            'status' => 'new',
        ]);
    }

    public function test_qr_food_and_qr_meds_redirect_to_login_and_return_to_intended_url(): void
    {
        $this->get('/qr/food')->assertRedirect('/login');

        $this->post('/login', [
            'username' => 'staff',
            'password' => 'Staff@2026',
        ])->assertRedirect('/qr/food');

        $this->get('/qr/food')->assertOk()->assertSee('Food Sponsorship Quick Entry');

        $this->post('/logout');

        $this->get('/qr/meds')->assertRedirect('/login');

        $this->post('/login', [
            'username' => 'caretaker',
            'password' => 'Care@2026',
        ])->assertRedirect('/qr/meds');

        $this->get('/qr/meds')->assertOk()->assertSee('Live Medicine Administration');
    }

    public function test_role_based_access_control_enforced_across_modules(): void
    {
        $caretaker = User::where('username', 'caretaker')->firstOrFail();
        $staff = User::where('username', 'staff')->firstOrFail();
        $accountant = User::where('username', 'accountant')->firstOrFail();

        $this->actingAs($caretaker)->get('/admin/accounting')->assertForbidden();
        $this->actingAs($caretaker)->get('/admin/users')->assertForbidden();

        $this->actingAs($staff)->get('/qr/meds')->assertForbidden();
        $this->actingAs($staff)->get('/admin/accounting')->assertForbidden();

        $this->actingAs($accountant)->get('/admin/cms')->assertForbidden();
        $this->actingAs($accountant)->get('/admin/accounting')->assertOk();
    }

    public function test_food_sponsorship_creation_bulk_generates_reminders(): void
    {
        $staff = User::where('username', 'staff')->firstOrFail();

        $this->actingAs($staff)->post('/food/sponsorships', [
            'sponsorship_date' => today()->subDays(7)->toDateString(),
            'meal_type' => 'lunch',
            'donor_name' => 'Anand Krishnan',
            'donor_phone' => '+91 94477 55110',
            'occasion' => 'birthday',
            'amount_rupees' => '3000.50',
            'reminder_frequency' => 'weekly',
            'reminder_start_date' => today()->subWeek()->toDateString(),
            'reminder_end_date' => today()->toDateString(),
            'recurrence_weekdays' => [today()->dayOfWeek],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $sponsorship = FoodSponsorship::where('donor_name', 'Anand Krishnan')->firstOrFail();
        $this->assertSame(300050, $sponsorship->amount_paise);

        $reminders = DonorReminder::where('food_sponsorship_id', $sponsorship->id)->ordered()->get();
        $this->assertCount(2, $reminders);
        $this->assertSame(today()->subWeek()->toDateString(), $reminders->first()->due_date->toDateString());
        $this->assertSame('pending', $reminders->first()->status);

        // Staff marks reminder sent
        $reminder = $reminders->first();
        $this->actingAs($staff)->patch("/food/reminders/{$reminder->id}", [
            'status' => 'sent',
        ])->assertRedirect();

        $this->assertSame('sent', $reminder->fresh()->status);

        // Verify Export Excel (CSV) & Print / Save as PDF routes
        $month = today()->format('Y-m');
        $this->actingAs($staff)
            ->get("/admin/food/export?month={$month}")
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($staff)
            ->get("/admin/food/print?month={$month}")
            ->assertOk()
            ->assertSee('Food Sponsorship & Donor Reminder Report')
            ->assertSee('Dr. Mathew George');

        $caretaker = User::where('username', 'caretaker')->firstOrFail();
        $this->actingAs($caretaker)->get("/admin/food/export?month={$month}")->assertForbidden();
        $this->actingAs($caretaker)->get("/admin/food/print?month={$month}")->assertForbidden();
    }

    public function test_food_range_weekly_pattern_and_standby_donor_flows(): void
    {
        $staff = User::where('username', 'staff')->firstOrFail();

        // 1. Date range booking (5 consecutive days, single anchor reminder)
        $this->actingAs($staff)->post('/food/sponsorships', [
            'booking_type' => 'range',
            'sponsorship_date' => '2026-12-01',
            'end_date' => '2026-12-05',
            'meal_type' => 'lunch',
            'donor_name' => 'Range Donor Family',
            'donor_phone' => '+91 94470 00001',
            'occasion' => 'other',
            'amount_rupees' => '3000.00',
            'reminder_frequency' => 'monthly',
            'reminder_start_date' => '2026-12-01',
            'reminder_end_date' => '2027-01-01',
            'recurrence_day' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $rangeRows = FoodSponsorship::where('donor_name', 'Range Donor Family')->get();
        $this->assertCount(5, $rangeRows);
        $this->assertSame(2, DonorReminder::where('food_sponsorship_id', $rangeRows->first()->id)->count());
        $this->assertNotNull($rangeRows->first()->batch_group_id);

        // 2. Every Sunday in Dec 2026 (Dec 6, 13, 20, 27 => 4 Sundays)
        $this->actingAs($staff)->post('/food/sponsorships', [
            'booking_type' => 'weekly_pattern',
            'sponsorship_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'repeat_weekday' => 'sun',
            'meal_type' => 'breakfast',
            'donor_name' => 'Sunday Annadanam Donor',
            'donor_phone' => '+91 94470 00002',
            'occasion' => 'other',
            'amount_rupees' => '1500.00',
            'reminder_frequency' => 'yearly',
            'reminder_start_date' => '2026-12-25',
            'reminder_end_date' => '2027-12-25',
            'recurrence_month' => 12,
            'recurrence_day' => 25,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $sundayRows = FoodSponsorship::where('donor_name', 'Sunday Annadanam Donor')->get();
        $this->assertCount(4, $sundayRows);
        $batchId = $sundayRows->first()->batch_group_id;

        // Delete entire recurring batch in one click
        $this->actingAs($staff)->delete("/food/batches/{$batchId}")->assertRedirect();
        $this->assertSame(0, FoodSponsorship::where('donor_name', 'Sunday Annadanam Donor')->count());

        // 3. Standby ("Call me anytime") donor pool + assign to open date
        $this->actingAs($staff)->post('/food/standby', [
            'donor_name' => 'On Call Well Wisher',
            'donor_phone' => '+91 98470 11223',
            'preferred_meal' => 'dinner',
            'notes' => 'Call anytime for empty slot',
        ])->assertRedirect();

        $donor = StandbyDonor::where('donor_name', 'On Call Well Wisher')->firstOrFail();

        $this->actingAs($staff)->post("/food/standby/{$donor->id}/assign", [
            'sponsorship_date' => '2026-12-28',
            'meal_type' => 'dinner',
            'amount_rupees' => '2000.00',
        ])->assertRedirect();

        $this->assertDatabaseHas(FoodSponsorship::class, [
            'donor_name' => 'On Call Well Wisher',
            'sponsorship_date' => '2026-12-28 00:00:00',
            'meal_type' => 'dinner',
            'amount_paise' => 200000,
        ]);
        $this->assertSame('2026-12-28', $donor->fresh()->last_sponsored_date->toDateString());
    }

    public function test_medicine_live_board_and_caretaker_dose_logging(): void
    {
        $caretaker = User::where('username', 'caretaker')->firstOrFail();
        $resident = Resident::firstOrFail();

        $schedule = MedicineSchedule::create([
            'resident_id' => $resident->id,
            'medicine_name' => 'Paracetamol 500mg',
            'dosage' => '1 Tablet',
            'administration_time' => now()->format('H:i:00'),
            'meal_relation' => 'after_food',
            'start_date' => today()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($caretaker)
            ->get('/qr/meds')
            ->assertOk()
            ->assertSee('Paracetamol 500mg');

        $this->actingAs($caretaker)
            ->post("/meds/schedules/{$schedule->id}/log", [
                'status' => 'given',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas(MedicineLog::class, [
            'medicine_schedule_id' => $schedule->id,
            'resident_id' => $resident->id,
            'status' => 'given',
            'administered_by' => $caretaker->id,
        ]);
    }

    public function test_medicine_multi_time_daily_weekly_and_monthly_schedules(): void
    {
        $caretaker = User::where('username', 'caretaker')->firstOrFail();
        $resident = Resident::firstOrFail();

        // 1. Save a 3-times-daily medicine in one request
        $this->actingAs($caretaker)->post('/meds/schedules', [
            'resident_id' => $resident->id,
            'medicine_name' => 'Amoxicillin 500mg',
            'administration_times' => ['08:00', '13:30', '20:30'],
            'dosages' => ['1 Capsule', '1 Capsule', '1 Capsule'],
            'meal_relations' => ['after_food', 'after_food', 'after_food'],
            'frequency' => 'daily',
            'start_date' => today()->toDateString(),
        ])->assertRedirect();

        $this->assertSame(
            3,
            MedicineSchedule::where('medicine_name', 'Amoxicillin 500mg')->count()
        );

        // 2. Weekly medicine due on a DIFFERENT weekday must NOT appear on /qr/meds today
        $otherDay = strtolower(today()->copy()->addDay()->format('D'));
        $todayDay = strtolower(today()->format('D'));

        $this->actingAs($caretaker)->post('/meds/schedules', [
            'resident_id' => $resident->id,
            'medicine_name' => 'Vitamin D Weekly Offday',
            'administration_times' => ['09:00'],
            'dosages' => ['1 Sachet'],
            'meal_relations' => ['after_food'],
            'frequency' => 'weekly',
            'days_of_week' => [$otherDay],
            'start_date' => today()->subWeek()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($caretaker)->post('/meds/schedules', [
            'resident_id' => $resident->id,
            'medicine_name' => 'Vitamin D Weekly Today',
            'administration_times' => ['10:00'],
            'dosages' => ['1 Sachet'],
            'meal_relations' => ['after_food'],
            'frequency' => 'weekly',
            'days_of_week' => [$todayDay],
            'start_date' => today()->subWeek()->toDateString(),
        ])->assertRedirect();

        $this->actingAs($caretaker)
            ->get('/qr/meds')
            ->assertOk()
            ->assertSee('Vitamin D Weekly Today')
            ->assertDontSee('Vitamin D Weekly Offday');

        // 3. Monthly medicine set to day 31 fires safely on last day of short months (e.g. Feb 28 / Apr 30)
        $monthly = MedicineSchedule::create([
            'resident_id' => $resident->id,
            'medicine_name' => 'Monthly B12 Injection',
            'dosage' => '1 ml',
            'administration_time' => '10:00:00',
            'meal_relation' => 'anytime',
            'frequency' => 'monthly',
            'day_of_month' => 31,
            'start_date' => '2026-01-01',
            'is_active' => true,
        ]);

        $this->assertTrue($monthly->isDueOnDate('2026-02-28'));
        $this->assertFalse($monthly->isDueOnDate('2026-02-27'));
        $this->assertTrue($monthly->isDueOnDate('2026-04-30'));
        $this->assertSame('Monthly (31st)', $monthly->frequencyLabel());
    }

    public function test_accounting_stores_paise_exports_csv_and_renders_print_statement(): void
    {
        $accountant = User::where('username', 'accountant')->firstOrFail();
        $ledger = Ledger::where('code', 'GEN')->firstOrFail();

        $this->actingAs($accountant)->post('/admin/accounting/transactions', [
            'ledger_id' => $ledger->id,
            'transaction_date' => today()->toDateString(),
            'entry_type' => 'credit',
            'amount_rupees' => '5432.25',
            'payment_mode' => 'upi',
            'reference_number' => 'UPI-998877',
            'party_name' => 'Kochi Well-Wisher',
            'description' => 'Monthly Trust Support',
        ])->assertRedirect();

        $this->assertDatabaseHas(LedgerTransaction::class, [
            'ledger_id' => $ledger->id,
            'amount_paise' => 543225,
            'party_name' => 'Kochi Well-Wisher',
        ]);

        $this->actingAs($accountant)
            ->get('/admin/accounting/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($accountant)
            ->get('/admin/accounting/print')
            ->assertOk()
            ->assertSee('Income & Expenditure Audit Statement');
    }

    public function test_admin_can_view_printable_qr_codes(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin/qr-codes')
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee('/qr/food')
            ->assertSee('/qr/meds');
    }

    public function test_https_proxy_headers_generate_https_asset_urls_for_tunnels(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'demo.ngrok-free.dev',
            'X-Forwarded-Port' => '443',
        ])->get('/');

        $response->assertOk()
            ->assertSee('https://demo.ngrok-free.dev/kanivu-build/assets/', false)
            ->assertDontSee('http://demo.ngrok-free.dev/kanivu-build/assets/', false);
    }
}
