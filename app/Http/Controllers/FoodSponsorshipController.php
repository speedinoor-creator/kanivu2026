<?php

namespace App\Http\Controllers;

use App\Models\DonorReminder;
use App\Models\FoodSponsorship;
use App\Models\StandbyDonor;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FoodSponsorshipController extends Controller
{
    public function index(Request $request): View
    {
        $currentMonth = $this->resolveMonth($request);

        $gridStart = $currentMonth->copy()->startOfWeek(Carbon::SUNDAY);
        $gridEnd = $currentMonth->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);
        $bookings = FoodSponsorship::query()
            ->with(['nextReminder', 'reminderRule'])
            ->where('sponsorship_date', '>=', $gridStart->toDateString())
            ->where('sponsorship_date', '<', $gridEnd->copy()->addDay()->toDateString())
            ->orderBy('sponsorship_date')
            ->orderBy('meal_type')
            ->get();

        $calendarDays = $this->buildCalendarGrid($currentMonth, $gridStart, $gridEnd, $bookings);
        $activeBookings = $bookings->filter(
            fn (FoodSponsorship $booking): bool => $booking->status !== 'cancelled'
                && $booking->sponsorship_date->isSameMonth($currentMonth)
        );

        $pendingReminders = DonorReminder::query()
            ->with('foodSponsorship')
            ->pending()
            ->ordered()
            ->get();

        $standbySearch = trim((string) $request->string('standby_search')->substr(0, 150));
        $standbyDonors = StandbyDonor::query();
        if ($standbySearch !== '') {
            $standbyDonors->whereAny(['donor_name', 'donor_phone', 'donor_email'], 'like', "%{$standbySearch}%");
        }
        if ($request->query('standby_sort') === 'recent') {
            $standbyDonors->orderByDesc('id');
        } else {
            $standbyDonors->orderByDesc('is_active')
                ->orderBy('donor_name', $request->query('standby_sort') === 'desc' ? 'desc' : 'asc')
                ->orderBy('id');
        }

        return view('food.index', [
            'currentMonth' => $currentMonth,
            'prevMonth' => $currentMonth->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $currentMonth->copy()->addMonth()->format('Y-m'),
            'activeBookings' => $activeBookings,
            'sponsorships' => $this->sponsorshipList($request, $currentMonth),
            'calendarDays' => $calendarDays,
            'pendingReminders' => $pendingReminders,
            'standbyActiveCount' => StandbyDonor::active()->count(),
            'standbyDonors' => $standbyDonors->paginate(10, pageName: 'standby_page')->withQueryString()->fragment('standby-donors'),
            'mealTypes' => FoodSponsorship::MEAL_TYPES,
            'occasions' => FoodSponsorship::OCCASIONS,
            'frequencies' => DonorReminder::FREQUENCIES,
            'bookingTypes' => FoodSponsorship::BOOKING_TYPES,
            'weekdays' => FoodSponsorship::WEEKDAYS,
            'reminderWeekdays' => DonorReminder::WEEKDAYS,
            'reminderMonths' => DonorReminder::MONTHS,
            'preferredMeals' => StandbyDonor::PREFERRED_MEALS,
        ]);
    }

    /** @return LengthAwarePaginator<int, FoodSponsorship> */
    private function sponsorshipList(Request $request, Carbon $month): LengthAwarePaginator
    {
        $query = FoodSponsorship::query()->with(['nextReminder', 'reminderRule']);
        if ($request->query('scope') !== 'all') {
            $query->forMonth($month->year, $month->month);
        }

        $search = trim((string) $request->string('search')->substr(0, 150));
        if ($search !== '') {
            $query->whereAny(['donor_name', 'donor_phone', 'donor_email', 'occasion_person_name'], 'like', "%{$search}%");
        }

        [$column, $direction] = match ($request->query('sort')) {
            'date_desc' => ['sponsorship_date', 'desc'],
            'donor_asc' => ['donor_name', 'asc'],
            'donor_desc' => ['donor_name', 'desc'],
            'amount_desc' => ['amount_paise', 'desc'],
            'amount_asc' => ['amount_paise', 'asc'],
            default => ['sponsorship_date', 'asc'],
        };

        return $query->orderBy($column, $direction)
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString()
            ->fragment('sponsorships');
    }

    public function qrPortal(Request $request): View
    {
        $selectedDate = $request->query('date', today()->toDateString());
        try {
            $date = Carbon::parse($selectedDate)->startOfDay();
        } catch (\Throwable) {
            $date = today();
        }

        $dateSponsorships = FoodSponsorship::query()
            ->with(['nextReminder', 'reminderRule'])
            ->active()
            ->forDate($date)
            ->orderBy('meal_type')
            ->get();

        $upcomingSponsorships = FoodSponsorship::query()
            ->with(['nextReminder', 'reminderRule'])
            ->active()
            ->whereDate('sponsorship_date', '>=', today()->toDateString())
            ->orderBy('sponsorship_date')
            ->orderBy('meal_type')
            ->take(12)
            ->get();

        $pendingReminders = DonorReminder::query()
            ->with('foodSponsorship')
            ->pending()
            ->ordered()
            ->take(10)
            ->get();

        $standbyDonors = StandbyDonor::query()
            ->active()
            ->orderBy('donor_name')
            ->get();

        return view('food.qr-portal', [
            'selectedDate' => $date,
            'dateSponsorships' => $dateSponsorships,
            'upcomingSponsorships' => $upcomingSponsorships,
            'pendingReminders' => $pendingReminders,
            'standbyDonors' => $standbyDonors,
            'mealTypes' => FoodSponsorship::MEAL_TYPES,
            'occasions' => FoodSponsorship::OCCASIONS,
            'frequencies' => DonorReminder::FREQUENCIES,
            'bookingTypes' => FoodSponsorship::BOOKING_TYPES,
            'weekdays' => FoodSponsorship::WEEKDAYS,
            'reminderWeekdays' => DonorReminder::WEEKDAYS,
            'reminderMonths' => DonorReminder::MONTHS,
            'preferredMeals' => StandbyDonor::PREFERRED_MEALS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->has('repeat_weekdays') && $request->filled('repeat_weekday')) {
            $request->merge(['repeat_weekdays' => [$request->input('repeat_weekday')]]);
        }

        $validated = $request->validate([
            ...$this->bookingScheduleRules(),
            ...$this->sponsorshipRules(),
        ], $this->bookingScheduleMessages());

        $bookingType = $validated['booking_type'] ?? 'single';
        $dates = $this->validatedBookingDates($bookingType, $validated);
        $bookingRule = $this->bookingRuleFrom($bookingType, $validated);
        $batchGroupId = count($dates) > 1 ? (string) Str::uuid() : null;
        $amountPaise = Money::toPaise($validated['amount_rupees'] ?? '0');
        $reminderSchedule = $this->reminderScheduleFrom($validated);
        $dateStrings = array_map(fn (Carbon $date): string => $date->toDateString(), $dates);

        DB::transaction(function () use ($dates, $dateStrings, $validated, $bookingType, $bookingRule, $batchGroupId, $amountPaise, $reminderSchedule, $request): void {
            $this->assertNoConflictingBookings($dateStrings, $validated['meal_type']);
            foreach ($dates as $idx => $date) {
                $isAnchor = $idx === 0;

                $sponsorship = FoodSponsorship::create([
                    'sponsorship_date' => $date->toDateString(),
                    'meal_type' => $validated['meal_type'],
                    'donor_name' => $validated['donor_name'],
                    'donor_phone' => $validated['donor_phone'],
                    'donor_email' => $validated['donor_email'] ?? null,
                    'occasion' => $validated['occasion'],
                    'occasion_person_name' => $validated['occasion_person_name'] ?? null,
                    'amount_paise' => $amountPaise,
                    'remarks' => $validated['remarks'] ?? null,
                    'status' => 'confirmed',
                    'booking_type' => $bookingType,
                    'booking_rule' => $bookingRule,
                    'batch_group_id' => $batchGroupId,
                    'created_by' => $request->user()?->id,
                ]);

                if ($isAnchor) {
                    $this->replacePendingReminders($sponsorship, $reminderSchedule);
                }
            }
        });

        $count = count($dates);
        $message = $count === 1
            ? 'Food sponsorship recorded for '.$dates[0]->format('d M Y').'.'
            : sprintf(
                'Booked %d sponsorships from %s to %s.',
                $count,
                $dates[0]->format('d M Y'),
                $dates[$count - 1]->format('d M Y')
            );

        $redirect = $request->routeIs('qr.food.sponsorships.store')
            ? to_route('qr.food', ['date' => $dates[0]->toDateString()])
            : to_route('food.index', ['month' => $dates[0]->format('Y-m')]);

        return $redirect->with('status', $message);
    }

    public function edit(FoodSponsorship $sponsorship): View
    {
        $reminderRule = $sponsorship->reminders()->ordered()->first();
        $bookingScheduleDefaults = $this->bookingScheduleDefaults($sponsorship);

        return view('food.edit', [
            'donor' => $sponsorship,
            'standby' => false,
            'mealTypes' => FoodSponsorship::MEAL_TYPES,
            'occasions' => FoodSponsorship::OCCASIONS,
            'bookingTypes' => FoodSponsorship::BOOKING_TYPES,
            'weekdays' => FoodSponsorship::WEEKDAYS,
            'bookingScheduleDefaults' => $bookingScheduleDefaults,
            'frequencies' => DonorReminder::FREQUENCIES,
            'reminderWeekdays' => DonorReminder::WEEKDAYS,
            'reminderMonths' => DonorReminder::MONTHS,
            'month' => $sponsorship->sponsorship_date->format('Y-m'),
            'frequencyDefault' => $reminderRule?->frequency ?? 'none',
            'reminderStartDateDefault' => $reminderRule?->start_date?->toDateString() ?? '',
            'reminderEndDateDefault' => $reminderRule?->end_date?->toDateString() ?? '',
            'recurrenceWeekdaysDefault' => $reminderRule?->recurrence_weekdays ?? [],
            'recurrenceDayDefault' => $reminderRule?->recurrence_day ?? '',
            'recurrenceMonthDefault' => $reminderRule?->recurrence_month ?? '',
        ]);
    }

    public function update(Request $request, FoodSponsorship $sponsorship): RedirectResponse
    {
        $hasBookingSchedule = $request->has('booking_type');
        $validated = $request->validate([
            ...$this->bookingScheduleRules(),
            ...$this->sponsorshipRules(),
        ], $this->bookingScheduleMessages());
        $bookingType = $hasBookingSchedule
            ? ($validated['booking_type'] ?? 'single')
            : ($sponsorship->booking_type ?? 'single');
        $dates = $hasBookingSchedule
            ? $this->validatedBookingDates($bookingType, $validated)
            : [Carbon::parse($validated['sponsorship_date'])->startOfDay()];
        $bookingRule = $hasBookingSchedule
            ? $this->bookingRuleFrom($bookingType, $validated)
            : $sponsorship->booking_rule;
        $validated['amount_paise'] = Money::toPaise($validated['amount_rupees'] ?? '0');
        unset($validated['amount_rupees']);
        $reminderSchedule = $this->reminderScheduleFrom($validated);
        unset(
            $validated['booking_type'],
            $validated['repeat_count'],
            $validated['repeat_weekdays'],
            $validated['repeat_days'],
            $validated['reminder_frequency'],
            $validated['reminder_start_date'],
            $validated['reminder_end_date'],
            $validated['recurrence_weekdays'],
            $validated['recurrence_day'],
            $validated['recurrence_month'],
        );

        $attributes = $validated;
        $attributes['sponsorship_date'] = $dates[0]->toDateString();
        if ($hasBookingSchedule) {
            $attributes['booking_type'] = $bookingType;
            $attributes['booking_rule'] = $bookingRule;
            $attributes['batch_group_id'] = $bookingType === 'single' || count($dates) === 1
                ? null
                : (string) Str::uuid();
        }
        $reuseExistingSeries = $hasBookingSchedule
            && $bookingType !== 'single'
            && $sponsorship->batch_group_id !== null
            && $dates[0]->toDateString() === $sponsorship->sponsorship_date->toDateString();
        $dateStrings = array_map(fn (Carbon $date): string => $date->toDateString(), $dates);
        $additionalDates = array_slice($dates, 1);

        DB::transaction(function () use ($sponsorship, $attributes, $dateStrings, $additionalDates, $reminderSchedule, $request, $reuseExistingSeries): void {
            $existingSeriesRows = $reuseExistingSeries
                ? FoodSponsorship::query()
                    ->where('batch_group_id', $sponsorship->batch_group_id)
                    ->where('id', '!=', $sponsorship->id)
                    ->whereIn('sponsorship_date', $dateStrings)
                    ->where('status', '!=', 'cancelled')
                    ->orderBy('sponsorship_date')
                    ->lockForUpdate()
                    ->get()
                : collect();

            $this->assertNoConflictingBookings(
                $dateStrings,
                $attributes['meal_type'],
                $sponsorship->id,
                $reuseExistingSeries ? $sponsorship->batch_group_id : null
            );
            $sponsorship->update($attributes);
            $this->replacePendingReminders($sponsorship, $reminderSchedule);

            foreach ($additionalDates as $date) {
                $newAttributes = $attributes;
                $newAttributes['sponsorship_date'] = $date->toDateString();

                $existingSeriesRow = $existingSeriesRows->first(
                    fn (FoodSponsorship $row): bool => $row->sponsorship_date->toDateString() === $date->toDateString()
                );

                if ($existingSeriesRow !== null) {
                    $existingSeriesRow->update($newAttributes);

                    continue;
                }

                $newAttributes['status'] = 'confirmed';
                $newAttributes['created_by'] = $request->user()?->id;
                FoodSponsorship::create($newAttributes);
            }
        });

        $date = $dates[0];
        $message = count($dates) > 1
            ? 'Sponsorship updated with '.count($dates).' booking dates.'
            : 'Sponsorship updated for '.$date->format('d M Y').'.';

        return to_route('food.index', ['month' => $date->format('Y-m')])
            ->with('status', $message)
            ->with('updated_day', $date->toDateString());
    }

    public function updateStatus(Request $request, FoodSponsorship $sponsorship): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(FoodSponsorship::STATUSES))],
        ]);

        $sponsorship->update(['status' => $validated['status']]);

        return back()->with('status', 'Sponsorship status updated.');
    }

    public function destroy(Request $request, FoodSponsorship $sponsorship): RedirectResponse
    {
        $sponsorship->delete();

        $params = array_filter([
            'month' => $request->input('month')
                ?: $sponsorship->sponsorship_date->format('Y-m'),
            'search' => $request->input('search'),
            'scope' => $request->input('scope'),
            'sort' => $request->input('sort'),
            'page' => $request->input('page'),
        ], fn ($value): bool => $value !== null && $value !== '');

        return redirect()->to(route('food.index', $params).'#sponsorships')
            ->with('status', 'Food sponsorship entry removed.');
    }

    public function destroyBatch(string $batchGroupId): RedirectResponse
    {
        $deleted = FoodSponsorship::where('batch_group_id', $batchGroupId)->delete();

        return back()->with('status', "Removed {$deleted} sponsorship date(s) in this recurring/month block.");
    }

    public function storeStandby(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->standbyRules());

        StandbyDonor::create(array_merge($validated, [
            'is_active' => true,
            'created_by' => $request->user()?->id,
        ]));

        return back()->with('status', 'On-call standby sponsor added to the donor pool.');
    }

    public function editStandby(Request $request, StandbyDonor $standbyDonor): View
    {
        return view('food.edit', [
            'donor' => $standbyDonor,
            'standby' => true,
            'mealTypes' => StandbyDonor::PREFERRED_MEALS,
            'month' => $this->resolveMonth($request)->format('Y-m'),
        ]);
    }

    public function updateStandby(Request $request, StandbyDonor $standbyDonor): RedirectResponse
    {
        $standbyDonor->update($request->validate($this->standbyRules()));

        return to_route('food.index', ['month' => $this->resolveMonth($request)->format('Y-m')])
            ->with('status', 'Standby donor updated.');
    }

    public function toggleStandby(StandbyDonor $standbyDonor): RedirectResponse
    {
        $standbyDonor->update(['is_active' => ! $standbyDonor->is_active]);

        return back()->with('status', 'Standby sponsor status updated.');
    }

    public function markStandbyCalled(StandbyDonor $standbyDonor): RedirectResponse
    {
        $standbyDonor->update(['last_called_date' => today()->toDateString()]);

        return back()->with('status', "Marked {$standbyDonor->donor_name} as contacted today.");
    }

    public function assignStandby(Request $request, StandbyDonor $standbyDonor): RedirectResponse
    {
        $validated = $request->validate([
            'sponsorship_date' => ['required', 'date'],
            'meal_type' => ['required', 'in:'.implode(',', array_keys(FoodSponsorship::MEAL_TYPES))],
            'amount_rupees' => ['nullable', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $date = Carbon::parse($validated['sponsorship_date'])->toDateString();

        DB::transaction(function () use ($standbyDonor, $validated, $date, $request): void {
            FoodSponsorship::create([
                'sponsorship_date' => $date,
                'meal_type' => $validated['meal_type'],
                'donor_name' => $standbyDonor->donor_name,
                'donor_phone' => $standbyDonor->donor_phone,
                'donor_email' => $standbyDonor->donor_email,
                'occasion' => 'other',
                'amount_paise' => Money::toPaise($validated['amount_rupees'] ?? '0'),
                'remarks' => $validated['remarks'] ?? ($standbyDonor->notes ? 'On-call sponsor: '.$standbyDonor->notes : 'Assigned from on-call standby pool.'),
                'status' => 'confirmed',
                'booking_type' => 'single',
                'created_by' => $request->user()?->id,
            ]);

            $standbyDonor->update([
                'last_called_date' => today()->toDateString(),
                'last_sponsored_date' => $date,
            ]);
        });

        return back()->with('status', "Assigned {$standbyDonor->donor_name} to ".Carbon::parse($date)->format('d M Y').'.');
    }

    public function destroyStandby(StandbyDonor $standbyDonor): RedirectResponse
    {
        $standbyDonor->delete();

        return back()->with('status', 'Standby sponsor removed.');
    }

    public function updateReminderStatus(Request $request, DonorReminder $reminder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:sent,dismissed'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $reminder->update([
            'status' => $validated['status'],
            'sent_at' => $validated['status'] === 'sent' ? now() : $reminder->sent_at,
            'dismissed_at' => $validated['status'] === 'dismissed' ? now() : $reminder->dismissed_at,
            'handled_by' => $request->user()?->id,
            'notes' => $validated['notes'] ?? $reminder->notes,
        ]);

        return back()->with('status', 'Reminder marked as '.$validated['status'].'.');
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $currentMonth = $this->resolveMonth($request);

        $sponsorships = FoodSponsorship::query()
            ->with(['creator', 'nextReminder', 'reminderRule'])
            ->forMonth((int) $currentMonth->year, (int) $currentMonth->month)
            ->orderBy('sponsorship_date')
            ->orderBy('meal_type')
            ->get();

        $pendingReminders = DonorReminder::query()
            ->with('foodSponsorship')
            ->pending()
            ->ordered()
            ->get();

        $standbyDonors = StandbyDonor::query()
            ->orderByDesc('is_active')
            ->orderBy('donor_name')
            ->get();

        $totalPaise = (int) $sponsorships->where('status', '!=', 'cancelled')->sum('amount_paise');
        $filename = 'kanivu-food-sponsorships-'.$currentMonth->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($sponsorships, $pendingReminders, $standbyDonors, $totalPaise, $currentMonth): void {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for Microsoft Excel compatibility (preserves Malayalam script)
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['KANIVU Charitable Trust Kunnamkulam - Food Sponsorships ('.$currentMonth->format('F Y').')']);
            fputcsv($handle, []);
            fputcsv($handle, [
                'Date',
                'Meal Slot',
                'Booking Type',
                'Donor Name',
                'Phone',
                'Email',
                'Occasion',
                'Honoree',
                'Amount (INR)',
                'Reminder Schedule',
                'Next Reminder Date',
                'Status',
                'Remarks',
            ]);

            foreach ($sponsorships as $sp) {
                fputcsv($handle, [
                    $sp->sponsorship_date->format('Y-m-d'),
                    $sp->mealTypeLabel(),
                    $sp->bookingTypeLabel(),
                    $sp->donor_name,
                    $sp->donor_phone,
                    $sp->donor_email ?? '',
                    $sp->occasionLabel(),
                    $sp->occasion_person_name ?? '',
                    Money::toDecimal((int) $sp->amount_paise),
                    $sp->reminderScheduleLabel(),
                    $sp->nextReminder?->due_date?->format('Y-m-d') ?? '',
                    ucfirst($sp->status),
                    $sp->remarks ?? '',
                ]);
            }

            fputcsv($handle, [
                'TOTAL (Active)',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                Money::toDecimal($totalPaise),
                '',
                '',
                '',
                '',
            ]);

            fputcsv($handle, []);
            fputcsv($handle, ['PENDING DONOR REMINDERS']);
            fputcsv($handle, [
                'Due Date',
                'Frequency',
                'Donor Name',
                'Phone',
                'Meal Slot',
                'Status',
                'Notes',
            ]);

            foreach ($pendingReminders as $rem) {
                fputcsv($handle, [
                    $rem->due_date->format('Y-m-d'),
                    $rem->scheduleLabel(),
                    $rem->foodSponsorship?->donor_name ?? '',
                    $rem->foodSponsorship?->donor_phone ?? '',
                    $rem->mealSlotLabel(),
                    ucfirst($rem->status),
                    $rem->notes ?? '',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['ON-CALL / STANDBY SPONSORS']);
            fputcsv($handle, [
                'Donor Name',
                'Phone',
                'Preferred Meal',
                'Last Called',
                'Last Sponsored',
                'Status',
                'Notes',
            ]);

            foreach ($standbyDonors as $donor) {
                fputcsv($handle, [
                    $donor->donor_name,
                    $donor->donor_phone,
                    $donor->preferredMealLabel(),
                    $donor->last_called_date?->format('Y-m-d') ?? '',
                    $donor->last_sponsored_date?->format('Y-m-d') ?? '',
                    $donor->is_active ? 'Active' : 'Inactive',
                    $donor->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function printReport(Request $request): View
    {
        $currentMonth = $this->resolveMonth($request);

        $sponsorships = FoodSponsorship::query()
            ->with(['creator', 'nextReminder', 'reminderRule'])
            ->forMonth((int) $currentMonth->year, (int) $currentMonth->month)
            ->orderBy('sponsorship_date')
            ->orderBy('meal_type')
            ->get();

        $pendingReminders = DonorReminder::query()
            ->with('foodSponsorship')
            ->pending()
            ->ordered()
            ->get();

        $standbyDonors = StandbyDonor::query()
            ->active()
            ->orderBy('donor_name')
            ->get();

        $activeSponsorships = $sponsorships->where('status', '!=', 'cancelled');

        return view('food.print', [
            'currentMonth' => $currentMonth,
            'sponsorships' => $sponsorships,
            'pendingReminders' => $pendingReminders,
            'standbyDonors' => $standbyDonors,
            'totalPaise' => (int) $activeSponsorships->sum('amount_paise'),
            'activeCount' => $activeSponsorships->count(),
            'cancelledCount' => $sponsorships->where('status', 'cancelled')->count(),
        ]);
    }

    /** @return array<string, list<string>> */
    private function donorRules(): array
    {
        return [
            'donor_name' => ['required', 'string', 'max:150'],
            'donor_phone' => ['required', 'string', 'max:25'],
            'donor_email' => ['nullable', 'email', 'max:160'],
        ];
    }

    /** @return array<string, list<string>> */
    private function standbyRules(): array
    {
        return [
            ...$this->donorRules(),
            'preferred_meal' => ['required', 'in:'.implode(',', array_keys(StandbyDonor::PREFERRED_MEALS))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array{
     *     bookingType: string,
     *     repeatCount: int,
     *     repeatCountTouched: bool,
     *     weekdays: list<string>,
     *     monthDays: list<int>,
     *     amount: string
     * }
     */
    private function bookingScheduleDefaults(FoodSponsorship $sponsorship): array
    {
        $bookingType = $sponsorship->booking_type ?? 'single';
        $rule = $sponsorship->booking_rule ?? $this->inferBookingRule($sponsorship);

        return [
            'bookingType' => $bookingType,
            'repeatCount' => max(1, (int) ($rule['repeat_count'] ?? 1)),
            'repeatCountTouched' => $bookingType !== 'single',
            'weekdays' => array_values((array) ($rule['repeat_weekdays'] ?? [])),
            'monthDays' => array_map('intval', (array) ($rule['repeat_days'] ?? [])),
            'amount' => $sponsorship->amount_decimal,
        ];
    }

    /**
     * @return array{repeat_count: int, repeat_weekdays: list<string>, repeat_days: list<int>}
     */
    private function inferBookingRule(FoodSponsorship $sponsorship): array
    {
        $series = $sponsorship->batch_group_id
            ? FoodSponsorship::query()
                ->where('batch_group_id', $sponsorship->batch_group_id)
                ->where('sponsorship_date', '>=', $sponsorship->sponsorship_date->toDateString())
                ->orderBy('sponsorship_date')
                ->get(['sponsorship_date'])
            : collect([$sponsorship]);
        $dates = $series
            ->pluck('sponsorship_date')
            ->map(fn ($date): Carbon => Carbon::parse($date));
        $startDate = $sponsorship->sponsorship_date;
        $lastDate = $dates->last() ?? $startDate;
        $weekdays = $dates
            ->map(fn (Carbon $date): string => strtolower($date->format('D')))
            ->unique()
            ->values()
            ->all();
        $monthDays = $dates
            ->map(fn (Carbon $date): int => $date->day)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $repeatCount = match ($sponsorship->booking_type) {
            'range' => max(1, $dates->count()),
            'weekly_pattern' => max(1, (int) ceil(($startDate->diffInDays($lastDate) + 1) / 7)),
            'monthly' => max(1, (($lastDate->year - $startDate->year) * 12) + $lastDate->month - $startDate->month + 1),
            'yearly' => max(1, $lastDate->year - $startDate->year + 1),
            default => 1,
        };

        return [
            'repeat_count' => $repeatCount,
            'repeat_weekdays' => $weekdays,
            'repeat_days' => $monthDays,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<Carbon>
     */
    private function validatedBookingDates(string $bookingType, array $validated): array
    {
        $dates = $this->resolveBookingDates(
            $bookingType,
            Carbon::parse($validated['sponsorship_date'])->startOfDay(),
            (int) ($validated['repeat_count'] ?? 1),
            $validated['repeat_weekdays'] ?? [],
            $validated['repeat_days'] ?? []
        );

        if ($dates === []) {
            $errorKey = $bookingType === 'monthly' ? 'repeat_days' : 'repeat_weekdays';
            $errorMessage = $bookingType === 'monthly'
                ? 'None of the selected calendar days exist on or after the start date in this period.'
                : 'No dates matched the selected weekday rule.';

            throw ValidationException::withMessages([$errorKey => $errorMessage]);
        }

        if (count($dates) > FoodSponsorship::MAX_BOOKINGS) {
            throw ValidationException::withMessages([
                'repeat_count' => 'A booking can include up to '.FoodSponsorship::MAX_BOOKINGS.' dates. Reduce the repeat count or selected days.',
            ]);
        }

        return $dates;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{repeat_count: int, repeat_weekdays: list<string>, repeat_days: list<int>}|null
     */
    private function bookingRuleFrom(string $bookingType, array $validated): ?array
    {
        if ($bookingType === 'single') {
            return null;
        }

        return [
            'repeat_count' => (int) $validated['repeat_count'],
            'repeat_weekdays' => array_values($validated['repeat_weekdays'] ?? []),
            'repeat_days' => array_values(array_map('intval', $validated['repeat_days'] ?? [])),
        ];
    }

    /**
     * @param  list<string>  $dateStrings
     */
    private function assertNoConflictingBookings(
        array $dateStrings,
        string $mealType,
        ?int $exceptId = null,
        ?string $exceptBatchGroupId = null
    ): void
    {
        $query = FoodSponsorship::query()
            ->whereIn('sponsorship_date', $dateStrings)
            ->where('meal_type', $mealType)
            ->where('status', '!=', 'cancelled')
            ->orderBy('sponsorship_date')
            ->lockForUpdate();

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        if ($exceptBatchGroupId !== null) {
            $query->where(function ($query) use ($exceptBatchGroupId): void {
                $query->whereNull('batch_group_id')
                    ->orWhere('batch_group_id', '!=', $exceptBatchGroupId);
            });
        }

        $conflictingDates = $query
            ->pluck('sponsorship_date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->unique()
            ->values();

        if ($conflictingDates->isEmpty()) {
            return;
        }

        $datesList = $conflictingDates
            ->map(fn ($date): string => Carbon::parse($date)->format('d M Y'))
            ->implode(', ');

        throw ValidationException::withMessages([
            'sponsorship_date' => "The selected meal slot is already booked on: {$datesList}. Choose a different date or meal slot.",
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function bookingScheduleRules(): array
    {
        $bookingTypes = implode(',', array_keys(FoodSponsorship::BOOKING_TYPES));
        $weekdays = implode(',', array_keys(FoodSponsorship::WEEKDAYS));

        return [
            'booking_type' => ['nullable', "in:{$bookingTypes}"],
            'repeat_count' => ['exclude_unless:booking_type,weekly_pattern,monthly,yearly,range', 'required', 'integer', 'min:1', 'max:'.FoodSponsorship::MAX_BOOKINGS],
            'repeat_weekdays' => ['exclude_unless:booking_type,weekly_pattern', 'required', 'array', 'list', 'min:1', 'max:7'],
            'repeat_weekdays.*' => ['required', 'string', 'distinct', "in:{$weekdays}"],
            'repeat_days' => ['exclude_unless:booking_type,monthly', 'required', 'array', 'list', 'min:1', 'max:31'],
            'repeat_days.*' => ['required', 'integer', 'distinct', 'between:1,31'],
        ];
    }

    /** @return array<string, string> */
    private function bookingScheduleMessages(): array
    {
        return [
            'repeat_weekdays.required' => 'Select at least one day of the week.',
            'repeat_weekdays.*.distinct' => 'Select each weekday only once.',
            'repeat_weekdays.*.in' => 'Select a valid day of the week.',
            'repeat_days.required' => 'Select at least one calendar day.',
            'repeat_days.*.distinct' => 'Select each calendar day only once.',
            'repeat_days.*.between' => 'Choose calendar days from 1 to 31.',
            'repeat_count.required' => 'Enter how many weeks, months, years, or days to book.',
            'repeat_count.min' => 'The repeat count must be at least 1.',
        ];
    }

    /** @return array<string, list<string>> */
    private function sponsorshipRules(): array
    {
        return [
            ...$this->donorRules(),
            'sponsorship_date' => ['required', 'date_format:Y-m-d'],
            'meal_type' => ['required', 'in:'.implode(',', array_keys(FoodSponsorship::MEAL_TYPES))],
            'occasion' => ['required', 'in:'.implode(',', array_keys(FoodSponsorship::OCCASIONS))],
            'occasion_person_name' => ['nullable', 'string', 'max:150'],
            'amount_rupees' => ['nullable', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'reminder_frequency' => ['required', 'in:'.implode(',', array_keys(DonorReminder::FREQUENCIES))],
            'reminder_start_date' => ['exclude_unless:reminder_frequency,weekly,monthly,yearly', 'required', 'date_format:Y-m-d'],
            'reminder_end_date' => ['exclude_unless:reminder_frequency,weekly,monthly,yearly', 'required', 'date_format:Y-m-d', 'after_or_equal:reminder_start_date'],
            'recurrence_weekdays' => ['exclude_unless:reminder_frequency,weekly', 'required', 'array', 'list', 'min:1', 'max:7'],
            'recurrence_weekdays.*' => ['required', 'integer', 'distinct', 'between:0,6'],
            'recurrence_day' => ['exclude_unless:reminder_frequency,monthly,yearly', 'required', 'integer', 'between:1,31'],
            'recurrence_month' => ['exclude_unless:reminder_frequency,yearly', 'required', 'integer', 'between:1,12'],
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{frequency: string, start_date: ?string, end_date: ?string, meal_slot: string, weekdays: list<int>, day: ?int, month: ?int}
     */
    private function reminderScheduleFrom(array $validated): array
    {
        $frequency = (string) $validated['reminder_frequency'];
        $hasSchedule = $frequency !== 'none';

        return [
            'frequency' => $frequency,
            'start_date' => $hasSchedule ? (string) $validated['reminder_start_date'] : null,
            'end_date' => $hasSchedule ? (string) $validated['reminder_end_date'] : null,
            'meal_slot' => (string) $validated['meal_type'],
            'weekdays' => $frequency === 'weekly'
                ? array_values(array_map('intval', $validated['recurrence_weekdays']))
                : [],
            'day' => in_array($frequency, ['monthly', 'yearly'], true) ? (int) $validated['recurrence_day'] : null,
            'month' => $frequency === 'yearly' ? (int) $validated['recurrence_month'] : null,
        ];
    }

    /**
     * @param  array{frequency: string, start_date: ?string, end_date: ?string, meal_slot: string, weekdays: list<int>, day: ?int, month: ?int}  $schedule
     */
    private function replacePendingReminders(FoodSponsorship $sponsorship, array $schedule): void
    {
        $sponsorship->reminders()->pending()->delete();

        if ($schedule['frequency'] === 'none') {
            return;
        }

        $rows = [];
        $timestamp = now()->toDateTimeString();
        $weekdays = $schedule['weekdays'] === [] ? null : json_encode($schedule['weekdays'], JSON_THROW_ON_ERROR);

        foreach ($this->reminderDates($schedule) as $date) {
            $rows[] = [
                'food_sponsorship_id' => $sponsorship->id,
                'due_date' => $date->toDateString(),
                'frequency' => $schedule['frequency'],
                'start_date' => $schedule['start_date'],
                'end_date' => $schedule['end_date'],
                'meal_slot' => $schedule['meal_slot'],
                'recurrence_weekdays' => $weekdays,
                'recurrence_day' => $schedule['day'],
                'recurrence_month' => $schedule['month'],
                'status' => 'pending',
                'notes' => sprintf(
                    'Scheduled %s reminder for %s (%s)',
                    $schedule['frequency'],
                    $sponsorship->donor_name,
                    $sponsorship->mealTypeLabel(),
                ),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

            if (count($rows) === 50) {
                DB::table('donor_reminders')->insertOrIgnore($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            DB::table('donor_reminders')->insertOrIgnore($rows);
        }
    }

    /**
     * @param  array{frequency: string, start_date: ?string, end_date: ?string, meal_slot: string, weekdays: list<int>, day: ?int, month: ?int}  $schedule
     * @return \Generator<int, Carbon>
     */
    private function reminderDates(array $schedule): \Generator
    {
        $start = Carbon::parse($schedule['start_date'])->startOfDay();
        $end = Carbon::parse($schedule['end_date'])->startOfDay();

        if ($schedule['frequency'] === 'weekly') {
            $cursor = $start->copy();

            while ($cursor->lte($end)) {
                if (in_array($cursor->dayOfWeek, $schedule['weekdays'], true)) {
                    yield $cursor->copy();
                }

                $cursor->addDay();
            }

            return;
        }

        if ($schedule['frequency'] === 'monthly') {
            $cursor = $start->copy()->startOfMonth();

            while ($cursor->lte($end)) {
                $date = $cursor->copy()->day(min($schedule['day'], $cursor->daysInMonth));

                if ($date->gte($start) && $date->lte($end)) {
                    yield $date;
                }

                $cursor->addMonthNoOverflow();
            }

            return;
        }

        $year = $start->year;
        while ($year <= $end->year) {
            $date = $start->copy()->setDate($year, $schedule['month'], 1);
            $date->day(min($schedule['day'], $date->daysInMonth));

            if ($date->gte($start) && $date->lte($end)) {
                yield $date;
            }

            $year++;
        }
    }

    /**
     * @param  list<string>  $repeatWeekdays
     * @param  list<int|string>  $repeatDays
     * @return list<Carbon>
     */
    private function resolveBookingDates(
        string $bookingType,
        Carbon $startDate,
        int $repeatCount,
        array $repeatWeekdays,
        array $repeatDays
    ): array
    {
        if ($bookingType === 'single') {
            return [$startDate->copy()];
        }

        $dates = [];

        if ($bookingType === 'range') {
            for ($offset = 0; $offset < $repeatCount; $offset++) {
                $dates[] = $startDate->copy()->addDays($offset);
            }

            return $dates;
        }

        if ($bookingType === 'weekly_pattern') {
            $cursor = $startDate->copy();
            $daysToCheck = $repeatCount * 7;

            for ($offset = 0; $offset < $daysToCheck; $offset++) {
                if (in_array(strtolower($cursor->format('D')), $repeatWeekdays, true)) {
                    $dates[] = $cursor->copy();
                }
                $cursor->addDay();
            }

            return $dates;
        }

        if ($bookingType === 'monthly') {
            $firstMonth = $startDate->copy()->startOfMonth();
            for ($offset = 0; $offset < $repeatCount; $offset++) {
                $month = $firstMonth->copy()->addMonthsNoOverflow($offset);

                foreach ($repeatDays as $selectedDay) {
                    $day = (int) $selectedDay;
                    if ($day > $month->daysInMonth) {
                        continue;
                    }

                    $date = $month->copy()->day($day);
                    if ($date->gte($startDate)) {
                        $dates[] = $date;
                    }
                }
            }

            usort($dates, fn (Carbon $left, Carbon $right): int => $left->getTimestamp() <=> $right->getTimestamp());

            return $dates;
        }

        if ($bookingType === 'yearly') {
            for ($offset = 0; $offset < $repeatCount; $offset++) {
                $yearMonth = $startDate->copy()->startOfMonth()->setYear($startDate->year + $offset);
                $day = $startDate->day;

                if ($day <= $yearMonth->daysInMonth) {
                    $dates[] = $yearMonth->copy()->day($day);
                }
            }

            return $dates;
        }

        return $dates;
    }

    private function resolveMonth(Request $request): Carbon
    {
        $monthParam = (string) $request->query('month', now()->format('Y-m'));
        try {
            return Carbon::createFromFormat('!Y-m', $monthParam)->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    /**
     * @param  Collection<int, FoodSponsorship>  $sponsorships
     * @return list<array{date: Carbon, inMonth: bool, isToday: bool, items: Collection<int, FoodSponsorship>}>
     */
    private function buildCalendarGrid(Carbon $monthStart, Carbon $gridStart, Carbon $gridEnd, Collection $sponsorships): array
    {
        $grouped = $sponsorships->where('status', '!=', 'cancelled')->groupBy(
            fn (FoodSponsorship $booking): string => $booking->sponsorship_date->toDateString()
        );

        $days = [];
        $cursor = $gridStart->copy();
        while ($cursor->lte($gridEnd)) {
            $dateStr = $cursor->toDateString();
            $days[] = [
                'date' => $cursor->copy(),
                'inMonth' => $cursor->month === $monthStart->month,
                'isToday' => $cursor->isToday(),
                'items' => $grouped->get($dateStr, collect()),
            ];
            $cursor->addDay();
        }

        return $days;
    }
}
