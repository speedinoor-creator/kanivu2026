<?php

namespace App\Models;

use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function scopeDueForReminder(Builder $query, ?Carbon $asOf = null): Builder
    {
        $date = ($asOf ?? today())->toDateString();

        return $query->active()
            ->where('reminder_frequency', '!=', 'none')
            ->whereNotNull('next_reminder_date')
            ->whereDate('next_reminder_date', '<=', $date);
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
            'weekly' => $this->next_reminder_date
                ? 'Weekly on '.$this->next_reminder_date->format('l')
                : 'Weekly',
            'monthly' => $this->reminder_day_of_month || $this->next_reminder_date
                ? 'Monthly on day '.($this->reminder_day_of_month ?? $this->next_reminder_date->day)
                : 'Monthly',
            default => $this->reminderFrequencyLabel(),
        };
    }

    public function bookingTypeLabel(): string
    {
        return self::BOOKING_TYPES[$this->booking_type ?? 'single'] ?? 'Single Day';
    }

    public static function calculateNextDate(Carbon $fromDate, string $frequency, ?int $dayOfMonth = null): ?Carbon
    {
        return match ($frequency) {
            'weekly' => $fromDate->copy()->addWeek(),
            'monthly' => self::calculateNextMonthlyDate($fromDate, $dayOfMonth),
            'yearly' => $fromDate->copy()->addYearNoOverflow(),
            default => null,
        };
    }

    private static function calculateNextMonthlyDate(Carbon $fromDate, ?int $dayOfMonth): Carbon
    {
        $nextDate = $fromDate->copy()->addMonthNoOverflow();
        if ($dayOfMonth === null) {
            return $nextDate;
        }

        return $nextDate->startOfMonth()->day(min($dayOfMonth, $nextDate->daysInMonth));
    }
}
