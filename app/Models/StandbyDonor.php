<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StandbyDonor extends Model
{
    public const PREFERRED_MEALS = [
        'any' => 'Any Meal Slot',
        'breakfast' => 'Breakfast (പ്രഭാതഭക്ഷണം)',
        'lunch' => 'Lunch (ഉച്ചഭക്ഷണം)',
        'dinner' => 'Dinner (അത്താഴം)',
        'tea_snacks' => 'Tea & Snacks',
        'full_day' => 'Full Day (മുഴുവൻ ദിവസത്തെ ഭക്ഷണം)',
    ];

    protected $fillable = [
        'donor_name',
        'donor_phone',
        'donor_email',
        'preferred_meal',
        'notes',
        'last_called_date',
        'last_sponsored_date',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'last_called_date' => 'date',
            'last_sponsored_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function preferredMealLabel(): string
    {
        return self::PREFERRED_MEALS[$this->preferred_meal] ?? ucfirst((string) $this->preferred_meal);
    }
}

