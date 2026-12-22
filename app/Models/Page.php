<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'subtitle',
        'hero_badge',
        'body',
        'meta_description',
        'cta_label',
        'cta_url',
        'extra_data',
        'is_published',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'extra_data' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

