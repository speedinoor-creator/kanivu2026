<?php

namespace App\Models;

use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

class FoodSponsorship extends Model
{
    public const MEAL_TYPES = [
        'breakfast' => 'Breakfast (പ്രഭാതഭക്ഷണം)',
        'lunch' => 'Lunch (ഉച്ചഭക്ഷണം)',
        'dinner' => 'Dinner (അത്താഴം)',
        'tea_snacks' => 'Tea & Snacks',
        'full_day' => 'Full Day (മുഴുവൻ ദിവസത്തെ ഭക്ഷണം)',
    ];

    public const OCCASIONS = [
        'birthday' => 'Birthday',
        'anniversary' => 'Wedding / Memorial Anniversary',
        'memorial' => 'In Loving Memory',
        'other' => 'Other / General Seva',
    ];

    public const REMINDER_FREQUENCIES = [
        'none' => 'No Reminder',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
    ];

    public const STATUSES = [
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const MAX_BOOKINGS = 366;

    public const BOOKING_TYPES = [
        'single' => 'Single Day',
        'range' => 'Every day in a date range',
        'weekly_pattern' => 'Weekly on selected days',
    ];

    public const WEEKDAYS = [
        'sun' => 'Sunday',
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
    ];

    public const REMINDER_WEEKDAYS = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    public const REMINDER_MONTHS = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    protected $fillable = [
        'sponsorship_date',
        'meal_type',
        'donor_name',
        'donor_phone',
        'donor_email',
        'occasion',
        'occasion_person_name',
        'amount_paise',
        'remarks',
        'reminder_frequency',
        'next_reminder_date',
        'reminder_day_of_month',
        'recurrence_weekday',
        'recurrence_day',
        'recurrence_month',
        'status',
        'booking_type',
        'batch_group_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sponsorship_date' => 'date',
            'next_reminder_date' => 'date',
            'reminder_day_of_month' => 'integer',
            'recurrence_weekday' => 'integer',
            'recurrence_day' => 'integer',
            'recurrence_month' => 'integer',
            'amount_paise' => 'integer',
        ];
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(DonorReminder::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', 'cancelled');
    }

    public function scopeForDate(Builder $query, Carbon|string $date): Builder
    {
        $dateString = $date instanceof Carbon ? $date->toDateString() : $date;

        return $query->whereDate('sponsorship_date', $dateString);
    }

    public function scopeForMonth(Builder $query, int $year, int $month): Builder
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();

        return $query->where('sponsorship_date', '>=', $start->toDateString())
            ->where('sponsorship_date', '<', $start->copy()->addMonth()->toDateString());
    }

    public function scopeScheduledOnDate(Builder $query, Carbon $date): Builder
    {
        self::addScheduledDateConstraints($query->getQuery(), $date);

        return $query;
    }

    public function scopeDueForReminder(Builder $query, ?Carbon $asOf = null): Builder
    {
        $asOf ??= today();
        $date = $asOf->toDateString();

        return $query->active()
            ->where('reminder_frequency', '!=', 'none')
            ->whereNotNull('next_reminder_date')
            ->where(function (QueryBuilder $query) use ($date, $asOf): void {
                $query->whereDate('next_reminder_date', '<', $date)
                    ->orWhere(function (QueryBuilder $query) use ($date, $asOf): void {
                        $query->whereDate('next_reminder_date', $date)
                            ->where(function (QueryBuilder $query) use ($asOf): void {
                                self::addScheduledDateConstraints($query, $asOf);
                            });
                    });
            });
    }

    public function getFormattedAmountAttribute(): string
    {
        return Money::format((int) $this->amount_paise);
    }

    public function getAmountDecimalAttribute(): string
    {
        return Money::toDecimal((int) $this->amount_paise);
    }

    public function mealTypeLabel(): string
    {
        return self::MEAL_TYPES[$this->meal_type] ?? ucfirst((string) $this->meal_type);
    }

    public function occasionLabel(): string
    {
        return self::OCCASIONS[$this->occasion] ?? ucfirst((string) $this->occasion);
    }

    public function reminderFrequencyLabel(): string
    {
        return self::REMINDER_FREQUENCIES[$this->reminder_frequency] ?? ucfirst((string) $this->reminder_frequency);
    }

    public function reminderScheduleLabel(): string
    {
        return match ($this->reminder_frequency) {
            'weekly' => 'Weekly on '.(self::REMINDER_WEEKDAYS[$this->recurrence_weekday ?? $this->next_reminder_date?->dayOfWeek] ?? 'selected weekday'),
            'monthly' => 'Monthly on day '.($this->recurrence_day ?? $this->reminder_day_of_month ?? $this->next_reminder_date?->day ?? 'selected day'),
            'yearly' => $this->yearlyReminderScheduleLabel(),
            default => $this->reminderFrequencyLabel(),
        };
    }

    public function matchesReminderDate(Carbon $date): bool
    {
        return match ($this->reminder_frequency) {
            'weekly' => ($this->recurrence_weekday ?? $this->next_reminder_date?->dayOfWeek) === $date->dayOfWeek,
            'monthly' => $this->matchesReminderDay($date, $this->recurrence_day ?? $this->reminder_day_of_month ?? $this->next_reminder_date?->day),
            'yearly' => ($this->recurrence_month ?? $this->next_reminder_date?->month) === $date->month
                && $this->matchesReminderDay($date, $this->recurrence_day ?? $this->next_reminder_date?->day),
            default => false,
        };
    }

    public function nextReminderDateAfter(Carbon $date): ?Carbon
    {
        $weekday = $this->recurrence_weekday
            ?? ($this->reminder_frequency === 'weekly' ? $this->next_reminder_date?->dayOfWeek : null);
        $day = $this->recurrence_day
            ?? ($this->reminder_frequency === 'monthly'
                ? $this->reminder_day_of_month ?? $this->next_reminder_date?->day
                : ($this->reminder_frequency === 'yearly' ? $this->next_reminder_date?->day : null));
        $month = $this->recurrence_month
            ?? ($this->reminder_frequency === 'yearly' ? $this->next_reminder_date?->month : null);

        return self::nextOccurrence($date, $this->reminder_frequency, $weekday, $day, $month);
    }

    public function bookingTypeLabel(): string
    {
        return self::BOOKING_TYPES[$this->booking_type ?? 'single'] ?? 'Single Day';
    }

    public static function nextOccurrence(
        Carbon $fromDate,
        string $frequency,
        ?int $weekday = null,
        ?int $day = null,
        ?int $month = null,
        bool $includeCurrentDate = false,
    ): ?Carbon {
        if ($frequency === 'weekly') {
            if ($weekday === null) {
                return $fromDate->copy()->addWeek();
            }

            $daysAhead = ($weekday - $fromDate->dayOfWeek + 7) % 7;

            return $fromDate->copy()->addDays($daysAhead === 0 && ! $includeCurrentDate ? 7 : $daysAhead);
        }

        if ($frequency === 'monthly') {
            if ($day === null) {
                return $fromDate->copy()->addMonthNoOverflow();
            }

            $candidate = self::dateInMonth($fromDate, $fromDate->month, $day);
            if ($candidate->toDateString() < $fromDate->toDateString()
                || ($candidate->isSameDay($fromDate) && ! $includeCurrentDate)) {
                $nextMonth = $fromDate->copy()->startOfMonth()->addMonthNoOverflow();
                $candidate = self::dateInMonth($nextMonth, $nextMonth->month, $day);
            }

            return $candidate;
        }

        if ($frequency === 'yearly') {
            if ($day === null || $month === null) {
                return $fromDate->copy()->addYearNoOverflow();
            }

            $candidate = self::dateInMonth($fromDate, $month, $day);
            if ($candidate->toDateString() < $fromDate->toDateString()
                || ($candidate->isSameDay($fromDate) && ! $includeCurrentDate)) {
                $candidate = self::dateInMonth($fromDate->copy()->addYearNoOverflow(), $month, $day);
            }

            return $candidate;
        }

        return null;
    }

    private function yearlyReminderScheduleLabel(): string
    {
        $month = $this->recurrence_month ?? $this->next_reminder_date?->month;
        $day = $this->recurrence_day ?? $this->next_reminder_date?->day;

        if ($month === null || $day === null) {
            return 'Yearly';
        }

        return 'Yearly on '.(self::REMINDER_MONTHS[$month] ?? 'month '.$month).' '.$day;
    }

    private function matchesReminderDay(Carbon $date, ?int $day): bool
    {
        return $day !== null && $date->day === min($day, $date->daysInMonth);
    }

    private static function dateInMonth(Carbon $year, int $month, int $day): Carbon
    {
        $date = $year->copy()->startOfYear()->month($month)->startOfMonth();

        return $date->day(min($day, $date->daysInMonth));
    }

    private static function addScheduledDateConstraints(QueryBuilder $query, Carbon $date): void
    {
        $dayMatches = static function (QueryBuilder $query) use ($date): void {
            $query->where('recurrence_day', $date->day);

            if ($date->day === $date->daysInMonth && $date->daysInMonth < 31) {
                $query->orWhere('recurrence_day', '>', $date->day);
            }
        };

        $query->where(function (QueryBuilder $query) use ($date, $dayMatches): void {
            $query->where(function (QueryBuilder $query) use ($date): void {
                $query->where('reminder_frequency', 'weekly')
                    ->where('recurrence_weekday', $date->dayOfWeek);
            })->orWhere(function (QueryBuilder $query) use ($date, $dayMatches): void {
                $query->where('reminder_frequency', 'monthly')
                    ->where($dayMatches);
            })->orWhere(function (QueryBuilder $query) use ($date, $dayMatches): void {
                $query->where('reminder_frequency', 'yearly')
                    ->where('recurrence_month', $date->month)
                    ->where($dayMatches);
            });
        });
    }
}
