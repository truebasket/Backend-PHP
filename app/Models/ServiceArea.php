<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceArea extends Model
{
    protected $fillable = [
        'city',
        'areas',
        'enabled',
        'service_radius_km',
        'commission_rate',
    ];

    protected $casts = [
        'areas' => 'array',
        'enabled' => 'boolean',
        'service_radius_km' => 'float',
        'commission_rate' => 'float',
    ];
}
