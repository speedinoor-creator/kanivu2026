<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonorReminder extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'sent' => 'Sent',
        'dismissed' => 'Dismissed',
    ];

    protected $fillable = [
        'food_sponsorship_id',
        'due_date',
        'frequency',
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

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('due_date')->orderBy('id');
    }
}

