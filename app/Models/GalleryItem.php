<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryItem extends Model
{
    public const CATEGORIES = [
        'event' => 'Events & Celebrations',
        'food_seva' => 'Annadanam & Food Seva',
        'medical_camp' => 'Medical Care',
        'campus' => 'Ente Veedu Campus',
        'community' => 'Community Outreach',
    ];

    protected $fillable = [
        'title',
        'caption',
        'category',
        'event_date',
        'image_path',
        'is_featured',
        'sort_order',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('event_date')->orderByDesc('id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getImageUrlAttribute(): string
    {
        if (str_starts_with($this->image_path, 'images/') || str_starts_with($this->image_path, 'http')) {
            return asset($this->image_path);
        }

        return asset('storage/' . ltrim($this->image_path, '/'));
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }
}

