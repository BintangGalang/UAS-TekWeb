<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'ticket_type_id',
        'ticket_code_unique',
        'is_scanned',
        'scanned_at',
    ];

    protected $casts = [
        'is_scanned' => 'boolean',
        'scanned_at' => 'datetime',
    ];

    // Auto-generate unique ticket code
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($detail) {
            if (empty($detail->ticket_code_unique)) {
                $detail->ticket_code_unique = self::generateUniqueCode();
            }
        });
    }

    // Generate unique ticket code
    public static function generateUniqueCode()
    {
        do {
            $code = 'TKT-' . strtoupper(Str::random(8)) . '-' . time();
        } while (self::where('ticket_code_unique', $code)->exists());

        return $code;
    }

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function ticketType()
    {
        return $this->belongsTo(TicketType::class);
    }

    // Scan ticket
    public function scan()
    {
        if ($this->is_scanned) {
            return [
                'success' => false,
                'message' => 'Tiket sudah pernah di-scan pada ' . $this->scanned_at->format('d M Y H:i'),
            ];
        }

        if (!$this->order->isPaid()) {
            return [
                'success' => false,
                'message' => 'Tiket belum dibayar',
            ];
        }

        $this->update([
            'is_scanned' => true,
            'scanned_at' => now(),
        ]);

        return [
            'success' => true,
            'message' => 'Tiket berhasil di-validasi',
            'ticket' => $this,
        ];
    }

    // Check if ticket is valid for entry
    public function isValidForEntry()
    {
        return $this->order->isPaid() && !$this->is_scanned;
    }

    // Scope for valid tickets
    public function scopeValid($query)
    {
        return $query->whereHas('order', function ($q) {
            $q->where('status', Order::STATUS_PAID);
        });
    }
}
