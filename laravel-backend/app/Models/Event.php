<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'location',
        'banner_image',
        'slug_seo',
        'category',
        'rating',
        'review_count',
        'is_active',
    ];

    protected $casts = [
        'rating' => 'decimal:1',
        'is_active' => 'boolean',
    ];

    // Auto-generate slug from name
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($event) {
            if (empty($event->slug_seo)) {
                $event->slug_seo = Str::slug($event->name);
            }
        });
    }

    // Relationships
    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class);
    }

    // Get available dates for this event
    public function getAvailableDates()
    {
        return $this->ticketTypes()
            ->select('available_date')
            ->distinct()
            ->orderBy('available_date')
            ->pluck('available_date');
    }

    // Get ticket types for specific date
    public function getTicketTypesForDate($date)
    {
        return $this->ticketTypes()
            ->where('available_date', $date)
            ->where('quota', '>', 0)
            ->get();
    }

    // Get minimum price
    public function getMinPriceAttribute()
    {
        return $this->ticketTypes()->min('price') ?? 0;
    }

    // Scope for active events
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope for search
    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('location', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%");
        });
    }
}
