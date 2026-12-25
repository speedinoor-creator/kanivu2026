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
        'application_number',
        'photo_path',
        'full_name',
        'name_ml',
        'age',
        'gender',
        'address',
        'room_number',
        'guardian_name',
        'guardian_relationship',
        'guardian_address',
        'guardian_phone',
        'occupation',
        'monthly_income',
        'category',
        'health_conditions',
        'allergies',
        'education',
        'identification_marks',
        'joining_reason',
        'emergency_contact',
        'declarant_name',
        'declaration_date',
        'office_care_of',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'declaration_date' => 'date',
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

