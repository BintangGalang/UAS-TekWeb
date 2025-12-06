<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketType extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'price',
        'quota',
        'available_date',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'quota' => 'integer',
        'available_date' => 'date',
    ];

    // Relationships
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class);
    }

    // Check if quota available
    public function hasQuota($quantity = 1)
    {
        return $this->quota >= $quantity;
    }

    // Reduce quota
    public function reduceQuota($quantity = 1)
    {
        if ($this->hasQuota($quantity)) {
            $this->decrement('quota', $quantity);
            return true;
        }
        return false;
    }

    // Restore quota (for cancelled orders)
    public function restoreQuota($quantity = 1)
    {
        $this->increment('quota', $quantity);
    }

    // Scope for available tickets
    public function scopeAvailable($query)
    {
        return $query->where('quota', '>', 0)
                     ->where('available_date', '>=', now()->toDateString());
    }

    // Scope for specific date
    public function scopeForDate($query, $date)
    {
        return $query->where('available_date', $date);
    }
}
