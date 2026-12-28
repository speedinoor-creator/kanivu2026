<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MedicineSchedule extends Model
{
    public const MEAL_RELATIONS = [
        'before_food' => 'Before Food',
        'after_food' => 'After Food',
        'with_food' => 'With Food',
        'empty_stomach' => 'Empty Stomach',
        'anytime' => 'Anytime',
    ];

    public const FREQUENCIES = [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'monthly' => 'Monthly',
    ];

    public const WEEKDAYS = [
        'sun' => 'Sun',
        'mon' => 'Mon',
        'tue' => 'Tue',
        'wed' => 'Wed',
        'thu' => 'Thu',
        'fri' => 'Fri',
        'sat' => 'Sat',
    ];

    protected $fillable = [
        'resident_id',
        'medicine_name',
        'dosage',
        'slot_dosage',
        'administration_time',
        'meal_relation',
        'frequency',
        'days_of_week',
        'day_of_month',
        'start_date',
        'end_date',
        'instructions',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'days_of_week' => 'array',
            'day_of_month' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MedicineLog::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActiveOnDate(Builder $query, Carbon|string|null $date = null): Builder
    {
        $target = $date instanceof Carbon ? $date->toDateString() : ($date ?? today()->toDateString());

        return $query->where('is_active', true)
            ->whereDate('start_date', '<=', $target)
            ->where(function (Builder $q) use ($target): void {
                $q->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $target);
            });
    }

    public function scopeOrderedByTime(Builder $query): Builder
    {
        return $query->orderBy('administration_time')->orderBy('id');
    }

    /**
     * Determine whether this schedule is actually due on the given date (handles daily/weekly/monthly + short months).
     */
    public function isDueOnDate(Carbon|string $date): bool
    {
        $target = $date instanceof Carbon ? $date->copy()->startOfDay() : Carbon::parse($date)->startOfDay();

        if (! $this->is_active) {
            return false;
        }
        if ($this->start_date && $target->lt($this->start_date->copy()->startOfDay())) {
            return false;
        }
        if ($this->end_date && $target->gt($this->end_date->copy()->startOfDay())) {
            return false;
        }

        return match ($this->frequency ?? 'daily') {
            'weekly' => in_array(strtolower($target->format('D')), $this->days_of_week ?? [], true),
            'monthly' => $this->day_of_month !== null
                && min((int) $this->day_of_month, $target->daysInMonth) === (int) $target->day,
            default => true,
        };
    }

    public function mealRelationLabel(): string
    {
        return self::MEAL_RELATIONS[$this->meal_relation] ?? ucfirst((string) $this->meal_relation);
    }

    public function frequencyLabel(): string
    {
        $freq = $this->frequency ?? 'daily';

        if ($freq === 'weekly') {
            $days = collect($this->days_of_week ?? [])
                ->map(fn (string $d) => self::WEEKDAYS[$d] ?? ucfirst($d))
                ->implode(', ');

            return $days !== '' ? "Weekly ({$days})" : 'Weekly';
        }

        if ($freq === 'monthly' && $this->day_of_month) {
            $day = (int) $this->day_of_month;
            $suffix = match ($day % 100) {
                11, 12, 13 => 'th',
                default => match ($day % 10) {
                    1 => 'st',
                    2 => 'nd',
                    3 => 'rd',
                    default => 'th',
                },
            };

            return "Monthly ({$day}{$suffix})";
        }

        return self::FREQUENCIES[$freq] ?? 'Daily';
    }

    public function formattedTime(): string
    {
        return Carbon::parse($this->administration_time)->format('h:i A');
    }

    public function slotDosage(): string
    {
        return $this->slot_dosage ?? $this->dosage;
    }

    public function isDueAround(?Carbon $now = null, int $windowMinutes = 60): bool
    {
        $current = $now ?? now();
        $scheduledToday = Carbon::parse($current->toDateString() . ' ' . $this->administration_time, $current->timezone);
        $diffMinutes = $current->diffInMinutes($scheduledToday, false);

        return abs($diffMinutes) <= $windowMinutes;
    }

    public function isOverdue(?Carbon $now = null, int $windowMinutes = 60): bool
    {
        $current = $now ?? now();
        $scheduledToday = Carbon::parse($current->toDateString() . ' ' . $this->administration_time, $current->timezone);

        return $scheduledToday->copy()->addMinutes($windowMinutes)->isPast();
    }
}
