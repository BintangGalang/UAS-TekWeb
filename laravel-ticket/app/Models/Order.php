<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'total_amount',
        'status',
        'payment_proof',
        'paid_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_PAID = 'paid';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_EXPIRED = 'expired';

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class);
    }

    // Mark as paid
    public function markAsPaid($paymentProof = null)
    {
        $this->update([
            'status' => self::STATUS_PAID,
            'payment_proof' => $paymentProof,
            'paid_at' => now(),
        ]);
    }

    // Cancel order and restore quota
    public function cancel()
    {
        // Restore quota for each ticket
        foreach ($this->orderDetails as $detail) {
            $detail->ticketType->restoreQuota();
        }

        $this->update(['status' => self::STATUS_CANCELLED]);
    }

    // Check if order is paid
    public function isPaid()
    {
        return $this->status === self::STATUS_PAID;
    }

    // Scope for user orders
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // Scope for paid orders
    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_PAID);
    }
}
