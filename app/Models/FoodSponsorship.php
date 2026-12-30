<?php

namespace App\Models;

use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public const STATUSES = [
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const MAX_BOOKINGS = 366;

    public const BOOKING_TYPES = [
        'single' => 'Single',
        'weekly_pattern' => 'Weekly',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
        'range' => 'Date Range (Days)',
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
        'status',
        'booking_type',
        'batch_group_id',
        'booking_rule',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'sponsorship_date' => 'date',
            'amount_paise' => 'integer',
            'booking_rule' => 'array',
        ];
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(DonorReminder::class);
    }

    public function nextReminder(): HasOne
    {
        return $this->hasOne(DonorReminder::class)
            ->where('status', 'pending')
            ->oldestOfMany('due_date');
    }

    public function reminderRule(): HasOne
    {
        return $this->hasOne(DonorReminder::class)->latestOfMany('due_date');
    }

    public function reminderScheduleLabel(): string
    {
        return $this->reminderRule?->scheduleLabel() ?? DonorReminder::FREQUENCIES['none'];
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

    public function bookingTypeLabel(): string
    {
        return self::BOOKING_TYPES[$this->booking_type ?? 'single'] ?? 'Single Day';
    }
}
