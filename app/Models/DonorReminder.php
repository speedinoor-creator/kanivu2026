<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorReminder extends Model
{
    public const FREQUENCIES = [
        'none' => 'No Reminder',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
    ];

    public const WEEKDAYS = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    public const MONTHS = [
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

    public const STATUSES = [
        'pending' => 'Pending',
        'sent' => 'Sent',
        'dismissed' => 'Dismissed',
    ];

    protected $fillable = [
        'food_sponsorship_id',
        'due_date',
        'frequency',
        'start_date',
        'end_date',
        'meal_slot',
        'recurrence_weekdays',
        'recurrence_day',
        'recurrence_month',
        'status',
        'sent_at',
        'dismissed_at',
        'handled_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'recurrence_weekdays' => 'array',
            'recurrence_day' => 'integer',
            'recurrence_month' => 'integer',
            'sent_at' => 'datetime',
            'dismissed_at' => 'datetime',
        ];
    }

    public function foodSponsorship(): BelongsTo
    {
        return $this->belongsTo(FoodSponsorship::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function scheduleLabel(): string
    {
        return match ($this->frequency) {
            'weekly' => $this->weeklyScheduleLabel(),
            'monthly' => 'Monthly on day '.($this->recurrence_day ?? $this->due_date->day),
            'yearly' => 'Yearly on '.(self::MONTHS[$this->recurrence_month ?? $this->due_date->month] ?? 'month '.$this->due_date->month)
                .' '.($this->recurrence_day ?? $this->due_date->day),
            default => self::FREQUENCIES[$this->frequency] ?? ucfirst((string) $this->frequency),
        };
    }

    public function mealSlotLabel(): string
    {
        if (! $this->meal_slot) {
            return $this->foodSponsorship?->mealTypeLabel() ?? 'Meal slot';
        }

        $mealSlot = (string) $this->meal_slot;

        return FoodSponsorship::MEAL_TYPES[$mealSlot]
            ?? ucfirst(str_replace('_', ' ', $mealSlot));
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('due_date')->orderBy('id');
    }

    private function weeklyScheduleLabel(): string
    {
        $weekdays = collect($this->recurrence_weekdays ?? [])
            ->map(fn (int|string $weekday): ?string => self::WEEKDAYS[(int) $weekday] ?? null)
            ->filter()
            ->implode(', ');

        return $weekdays === '' ? 'Weekly' : 'Weekly on '.$weekdays;
    }
}

