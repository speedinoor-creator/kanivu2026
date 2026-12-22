<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resident extends Model
{
    public const GENDERS = [
        'female' => 'Female',
        'male' => 'Male',
        'other' => 'Other',
    ];

    protected $fillable = [
        'full_name',
        'age',
        'gender',
        'room_number',
        'health_conditions',
        'allergies',
        'emergency_contact',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function medicineSchedules(): HasMany
    {
        return $this->hasMany(MedicineSchedule::class);
    }

    public function activeSchedules(): HasMany
    {
        return $this->hasMany(MedicineSchedule::class)->where('is_active', true)->orderBy('administration_time');
    }

    public function medicineLogs(): HasMany
    {
        return $this->hasMany(MedicineLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}

