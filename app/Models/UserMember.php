<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserMember extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'relationship',
        'photo'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'booked_for_member_id');
    }

    /**
     * Get all addresses for this member
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(MemberAddress::class, 'user_member_id');
    }
}
