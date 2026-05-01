<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MemberAddress extends Model
{
    use HasFactory;

    protected $table = 'member_addresses';

    protected $fillable = [
        'user_member_id',
        'label',
        'address',
        'apartment',
        'floor',
        'building_name',
        'area',
        'locality',
        'city',
        'state',
        'postal_code',
        'latitude',
        'longitude',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /**
     * Get the user member that owns this address
     */
    public function userMember(): BelongsTo
    {
        return $this->belongsTo(UserMember::class, 'user_member_id');
    }

    /**
     * Get all bookings made for this member to this address
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'booked_for_address_id');
    }

    /**
     * Get the user through the member
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id', 'id')
            ->through('userMember');
    }

    /**
     * Format address for display
     */
    public function getFormattedAddressAttribute(): string
    {
        $parts = [];
        
        if ($this->apartment) $parts[] = "Apt {$this->apartment}";
        if ($this->floor) $parts[] = "Floor {$this->floor}";
        if ($this->building_name) $parts[] = $this->building_name;
        if ($this->area) $parts[] = $this->area;
        if ($this->locality) $parts[] = $this->locality;
        if ($this->city) $parts[] = $this->city;

        return implode(', ', $parts);
    }

    /**
     * Set this address as default and unset others for the same member
     */
    public function setAsDefault(): void
    {
        // Unset other default addresses for this member
        MemberAddress::where('user_member_id', $this->user_member_id)
            ->where('id', '!=', $this->id)
            ->update(['is_default' => false]);

        // Set this as default
        $this->update(['is_default' => true]);
    }
}
