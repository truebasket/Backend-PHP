<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Partner;

class Booking extends Model
{
    protected $fillable = [
        'user_id',
        'address_id',
        'partner_id',
        'rejected_by_partners',
        'booking_type',
        'status',
        'coupon_code',
        'subtotal',
        'gst',
        'total',
        'tip_amount',
        'platform_fee',
        'payment_method',
        'payment_status',
        'scheduled_date',
        'time_slot',
        'selected_days',
        'start_date',
        'end_date',
        'duration',
        'total_visits',
        'subtotal_per_visit',
        'gst_per_visit',
        'total_per_visit',
        'grand_total',
        'booking_details',
        'booked_for_member_id',
        'booked_for_name',
        'booked_for_phone',
        'whatsapp_notified',
        'start_pin',
        'cancellation_reason',
        'cancellation_description',
        'partner_assigned_at',
        'service_started_at',
        'service_completed_at',
        'partner_rating',
        'partner_review',
        'rated_at',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'gst' => 'float',
        'total' => 'float',
        'tip_amount' => 'float',
        'platform_fee' => 'float',
        'subtotal_per_visit' => 'float',
        'gst_per_visit' => 'float',
        'total_per_visit' => 'float',
        'grand_total' => 'float',
        'total_visits' => 'integer',
        'selected_days' => 'array',
        'booking_details' => 'array',
        'rejected_by_partners' => 'array',
        'scheduled_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'whatsapp_notified' => 'boolean',
        'partner_assigned_at' => 'datetime',
        'service_started_at' => 'datetime',
        'service_completed_at' => 'datetime',
        'rated_at' => 'datetime',
        'partner_rating' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(BookingService::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
