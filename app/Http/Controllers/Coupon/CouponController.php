<?php

namespace App\Http\Controllers\Coupon;

use App\Models\Coupon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $coupons = Coupon::where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>=', now());
            })
            ->get();

        $formattedCoupons = $coupons->map(function ($coupon) {
            return [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'title' => $coupon->title,
                'subtitle' => $coupon->subtitle,
                'discount_type' => $coupon->discount_type,
                'discount_value' => $coupon->discount_value,
                'max_discount' => $coupon->max_discount,
                'terms' => $coupon->terms ?? [],
                'is_active' => $coupon->is_active,
                'expires_at' => $coupon->expires_at?->format('Y-m-d')
            ];
        })->toArray();

        return response()->json([
            'status' => 'success',
            'coupons' => $formattedCoupons
        ], 200);
    }

    public function validate(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'order_amount' => 'required|numeric|min:0'
        ]);

        $coupon = Coupon::where('code', strtoupper($validated['code']))->first();

        if (!$coupon) {
            return response()->json([
                'status' => 'error',
                'message' => 'Coupon not found'
            ], 400);
        }

        // Check if coupon is valid
        if (!$coupon->isValid($validated['order_amount'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Coupon not valid or already used'
            ], 400);
        }

        // Check if coupon is for first time users only
        if ($coupon->first_time_only) {
            // Check if user has any previous bookings
            $user = $request->user();
            $previousBookings = $user->bookings()->where('status', '!=', 'cancelled')->count();
            
            if ($previousBookings > 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This coupon is only applicable for first time users'
                ], 400);
            }
        }

        // Calculate discount
        $discount = $coupon->calculateDiscount($validated['order_amount']);
        $discountedTotal = $validated['order_amount'] - $discount;

        return response()->json([
            'status' => 'success',
            'message' => 'Coupon applied successfully',
            'coupon' => [
                'code' => $coupon->code,
                'discount_type' => $coupon->discount_type,
                'discount_value' => $coupon->discount_value,
                'max_discount' => $coupon->max_discount,
                'final_discount' => $discount,
                'discounted_total' => round($discountedTotal, 2)
            ]
        ], 200);
    }
}
