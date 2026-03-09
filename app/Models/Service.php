<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
        'category',
        'description',
        'price',
        'rating',
        'reviews_count',
        'duration',
        'image_url',
        'is_active',
        'includes',
        'does_not_include',
        'how_its_done'
    ];

    protected $casts = [
        'price' => 'float',
        'rating' => 'float',
        'reviews_count' => 'integer',
        'duration' => 'integer',
        'is_active' => 'boolean',
        'includes' => 'array',
        'does_not_include' => 'array',
        'how_its_done' => 'array'
    ];
}
