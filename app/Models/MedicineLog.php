<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineLog extends Model
{
    public const STATUSES = [
        'given' => 'Given',
        'skipped' => 'Skipped',
    ];

    protected $fillable = [
        'medicine_schedule_id',
        'resident_id',
        'log_date',
        'status',
        'administered_by',
        'administered_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'administered_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(MedicineSchedule::class, 'medicine_schedule_id');
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'administered_by');
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('log_date', $date);
    }
}

