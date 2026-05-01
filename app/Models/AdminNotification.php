<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $table = 'admin_notifications';

    protected $fillable = [
        'admin_id',
        'type',
        'message',
        'reference_type',
        'reference_id',
        'read',
    ];

    protected $casts = [
        'read' => 'boolean',
    ];

    public function admin()
    {
        return $this->belongsTo(AdminUser::class);
    }
}
