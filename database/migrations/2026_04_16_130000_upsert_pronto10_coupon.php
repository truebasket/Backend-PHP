<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('coupons')->updateOrInsert(
            ['code' => 'PRONTO10'],
            [
                'title' => 'Get Flat 10% off upto ₹200',
                'subtitle' => 'on all service bookings',
                'discount_type' => 'percentage',
                'discount_value' => 10,
                'max_discount' => 200,
                'min_order_amount' => 0,
                'terms' => json_encode([
                    'Applicable to all users',
                    'No minimum order amount required',
                ]),
                'first_time_only' => false,
                'is_active' => true,
                'expires_at' => null,
                'usage_limit' => null,
                'usage_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        DB::table('coupons')->where('code', 'PRONTO10')->delete();
    }
};
