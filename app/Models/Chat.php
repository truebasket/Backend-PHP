<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chat extends Model
{
    protected $fillable = [
        'type',
        'user_id',
        'partner_id',
        'admin_id',
        'job_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns this chat
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the partner in this chat (if user_partner type)
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Get the admin in this chat (if user_admin type)
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'admin_id');
    }

    /**
     * Get the booking/job for this chat (if user_partner type)
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'job_id');
    }

    /**
     * Get all messages in this chat
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get unread message count
     */
    public function unreadCount($userId, $userType = 'user'): int
    {
        return $this->messages()
            ->where('is_read', false)
            ->where(function ($query) use ($userId, $userType) {
                // Don't count sender's own messages as unread
                $query->whereNot(function ($q) use ($userId, $userType) {
                    $q->where('sender_id', $userId)
                      ->where('sender_type', $userType);
                });
            })
            ->count();
    }

    /**
     * Check if user can access this chat
     */
    public function canAccess($userId, $userType = 'user'): bool
    {
        if ($userType === 'user') {
            return $this->user_id === $userId;
        }

        if ($userType === 'partner') {
            return $this->partner_id === $userId;
        }

        if ($userType === 'admin') {
            return $this->admin_id === $userId;
        }

        return false;
    }

    /**
     * Get the other participant (not the current user)
     */
    public function getOtherParticipant($userId, $userType = 'user')
    {
        if ($this->type === 'user_admin') {
            return $userType === 'user' ? $this->admin : $this->user;
        }

        if ($this->type === 'user_partner') {
            return $userType === 'user' ? $this->partner : $this->user;
        }

        return null;
    }
}
