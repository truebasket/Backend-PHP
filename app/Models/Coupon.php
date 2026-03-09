<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'title',
        'subtitle',
        'discount_type',
        'discount_value',
        'max_discount',
        'min_order_amount',
        'terms',
        'first_time_only',
        'is_active',
        'expires_at',
        'usage_limit',
        'usage_count'
    ];

    protected $casts = [
        'discount_value' => 'float',
        'max_discount' => 'float',
        'min_order_amount' => 'integer',
        'terms' => 'array',
        'first_time_only' => 'boolean',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'usage_limit' => 'integer',
        'usage_count' => 'integer'
    ];

    public function isValid($orderAmount = null)
    {
        // Check if active
        if (!$this->is_active) {
            return false;
        }

        // Check expiration
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        // Check usage limit
        if ($this->usage_limit && $this->usage_count >= $this->usage_limit) {
            return false;
        }

        // Check minimum order amount
        if ($orderAmount && $orderAmount < $this->min_order_amount) {
            return false;
        }

        return true;
    }

    public function calculateDiscount($orderAmount)
    {
        if ($this->discount_type === 'percentage') {
            $discount = ($orderAmount * $this->discount_value) / 100;
            // Apply max discount limit if set
            if ($this->max_discount) {
                $discount = min($discount, $this->max_discount);
            }
        } else { // flat
            $discount = $this->discount_value;
        }

        return $discount;
    }
}
