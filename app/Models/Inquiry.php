<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inquiry extends Model
{
    public const TYPES = [
        'general' => 'General Inquiry',
        'food_sponsorship' => 'Food Sponsorship (Annadanam)',
        'donation' => 'Donation / CSR Support',
        'volunteer' => 'Volunteering',
        'admission' => 'Care & Admission',
    ];

    public const STATUSES = [
        'new' => 'New',
        'in_review' => 'In Review',
        'resolved' => 'Resolved',
        'archived' => 'Archived',
    ];

    protected $fillable = [
        'name',
        'phone',
        'email',
        'inquiry_type',
        'subject',
        'message',
        'status',
        'admin_notes',
        'handled_by',
        'handled_at',
    ];

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    public function scopeWithStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->inquiry_type] ?? ucfirst((string) $this->inquiry_type);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}

