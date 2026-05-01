<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $fillable = [
        'user_id',
        'booking_id',
        'assigned_to_admin_id',
        'type',
        'status',
        'priority',
        'description',
        'attachments',
        'resolution',
        'refund_amount',
        'resolved_at',
        'closed_at',
    ];

    protected $casts = [
        'attachments' => 'array',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'refund_amount' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function assignedAdmin()
    {
        return $this->belongsTo(AdminUser::class, 'assigned_to_admin_id');
    }

    public function messages()
    {
        return $this->hasMany(ComplaintMessage::class);
    }
}
