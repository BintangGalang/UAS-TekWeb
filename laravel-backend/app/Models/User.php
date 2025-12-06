<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    const ROLE_USER = 'user';
    const ROLE_ADMIN = 'admin';

    // Relationships
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Check if user is admin
    public function isAdmin()
    {
        return $this->role === self::ROLE_ADMIN;
    }

    // Get all tickets for user
    public function getTickets()
    {
        return OrderDetail::whereHas('order', function ($query) {
            $query->where('user_id', $this->id)
                  ->where('status', Order::STATUS_PAID);
        })->with(['ticketType.event', 'order'])->get();
    }
}
