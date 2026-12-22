<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'summary',
        'published_at',
        'expires_at',
        'is_pinned',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'date',
            'expires_at' => 'date',
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        $today = today()->toDateString();

        return $query->where('is_active', true)
            ->whereDate('published_at', '<=', $today)
            ->where(function (Builder $q) use ($today): void {
                $q->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', $today);
            });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('published_at')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

