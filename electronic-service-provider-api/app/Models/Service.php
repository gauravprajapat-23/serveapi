<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $table = 'services';

    protected $fillable = [
        'category_id',
        'service_name',
        'slug',
        'short_description',
        'description',
        'whats_included',
        'process_steps',
        'faq_items',
        'cities_available',
        'base_price',
        'estimated_duration_minutes',
        'thumbnail_image',
        'is_featured',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'whats_included' => 'array',
            'process_steps' => 'array',
            'faq_items' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id');
    }

    public function bookingItems(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function serviceImages(): HasMany
    {
        return $this->hasMany(ServiceImage::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ServiceImage::class);
    }

    public function favoriteServices(): HasMany
    {
        return $this->hasMany(FavoriteService::class);
    }
}
