<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = [
        'chat_id',
        'sender_id',
        'sender_type',
        'message',
        'message_type',
        'file_path',
        'file_url',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $appends = [
        'formatted_time',
    ];

    /**
     * Get the chat that owns this message
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    /**
     * Get sender details based on sender_type
     */
    public function getSender()
    {
        return match ($this->sender_type) {
            'user' => User::find($this->sender_id),
            'partner' => Partner::find($this->sender_id),
            'admin' => AdminUser::find($this->sender_id),
            default => null,
        };
    }

    /**
     * Mark message as read
     */
    public function markAsRead(): void
    {
        $this->update(['is_read' => true]);
    }

    /**
     * Get formatted time for API response
     */
    public function getFormattedTimeAttribute(): string
    {
        return $this->created_at->format('Y-m-d H:i:s');
    }
}
