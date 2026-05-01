<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminUser extends Model
{
    protected $table = 'admin_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'permissions',
        'status',
        'api_token',
        'api_token_created_at',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = ['password', 'api_token'];

    protected $casts = [
        'permissions' => 'array',
        'api_token_created_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'assigned_to_admin_id');
    }

    public function auditLogs()
    {
        return $this->hasMany(AdminAuditLog::class, 'admin_id');
    }

    public function notifications()
    {
        return $this->hasMany(AdminNotification::class, 'admin_id');
    }
}
