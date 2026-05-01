<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = [
        'phone',
        'email',
        'password',
        'name',
        'gender',
        'age',
        'bio',
        'photo_path',
        'photo_url',
        'services',
        'rating',
        'reviews_count',
        'total_jobs',
        'is_verified',
        'is_active',
        'otp',
        'otp_expires_at',
        'api_token',
        'api_token_created_at',
        'password_reset_otp',
        'password_reset_otp_expires_at',
        'experience',
        'available_days',
        'preferred_time_slots',
        'preferred_working_area',
        'id_proof_path',
        'id_proof_url',
        'id_proof_type',
        'other_proof_path',
        'other_proof_url',
        'other_proof_type',
        'emergency_contact',
        'is_id_verified',
        'is_professional_complete',
        'profile_submitted',
        'profile_submitted_at',
        'is_available', 'current_latitude', 'current_longitude', 'location_updated_at', 'lock_location',
        'bank_account_holder_name',
        'bank_name',
        'bank_account_number',
        'bank_ifsc_code',
        'bank_branch_name',
    ];

    protected $casts = [
        'gender' => 'string',
        'age' => 'integer',
        'rating' => 'float',
        'reviews_count' => 'integer',
        'total_jobs' => 'integer',
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
        'otp_expires_at' => 'datetime',
        'api_token_created_at' => 'datetime',
        'password_reset_otp_expires_at' => 'datetime',
        'services' => 'array',
        'available_days' => 'array',
        'preferred_time_slots' => 'array',
        'is_id_verified' => 'boolean',
        'is_professional_complete' => 'boolean',
        'profile_submitted' => 'boolean',
        'profile_submitted_at' => 'datetime',
        'is_available' => 'boolean',
        'current_latitude' => 'float',
        'current_longitude' => 'float',
        'location_updated_at' => 'datetime',
    ];

    protected $hidden = [
        'otp',
        'api_token',
        'password',
        'password_reset_otp',
    ];

    public function bookings()
    {
        return $this->hasMany(\App\Models\Booking::class);
    }
}
