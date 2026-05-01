<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'PRONTO10',
                'title' => 'Get Flat 10% off upto ₹200',
                'subtitle' => 'on all service bookings',
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'max_discount' => 200,
                'min_order_amount' => 0,
                'terms' => [
                    'Applicable to all users',
                    'No minimum order amount required'
                ],
                'first_time_only' => false,
                'is_active' => true,
                'expires_at' => null,
                'usage_limit' => null,
                'usage_count' => 0,
            ],
            [
                'code' => 'HELLO',
                'title' => 'Get Flat 75% off upto ₹50',
                'subtitle' => 'on your first transaction',
                'discount_type' => 'percentage',
                'discount_value' => 75,
                'max_discount' => 50,
                'min_order_amount' => 200,
                'terms' => [
                    'Applicable only for first time user',
                    'Valid on minimum order of ₹200'
                ],
                'first_time_only' => true,
                'is_active' => true,
                'expires_at' => now()->addDays(30)
            ],
            [
                'code' => 'WELCOME50',
                'title' => 'Get Flat 50% off',
                'subtitle' => 'on your booking',
                'discount_type' => 'percentage',
                'discount_value' => 50,
                'max_discount' => 100,
                'min_order_amount' => 300,
                'terms' => [
                    'Applicable only for first time user',
                    'Valid on minimum order of ₹300'
                ],
                'first_time_only' => true,
                'is_active' => true,
                'expires_at' => now()->addDays(45)
            ],
            [
                'code' => 'FLAT200',
                'title' => 'Get Flat ₹200 off',
                'subtitle' => 'on orders above ₹500',
                'discount_type' => 'flat',
                'discount_value' => 200,
                'max_discount' => null,
                'min_order_amount' => 500,
                'terms' => [
                    'Valid on all users',
                    'Valid on minimum order of ₹500'
                ],
                'first_time_only' => false,
                'is_active' => true,
                'expires_at' => now()->addDays(60)
            ],
            [
                'code' => 'SPRING25',
                'title' => 'Get 25% off',
                'subtitle' => 'Spring special offer',
                'discount_type' => 'percentage',
                'discount_value' => 25,
                'max_discount' => 75,
                'min_order_amount' => 250,
                'terms' => [
                    'Applicable to all users',
                    'Valid during spring season'
                ],
                'first_time_only' => false,
                'is_active' => true,
                'expires_at' => now()->addDays(90)
            ]
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(
                ['code' => $coupon['code']],
                $coupon
            );
        }
    }
}
