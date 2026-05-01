<?php

namespace App\Http\Controllers\Coupon;

use App\Models\Coupon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CouponController extends Controller
{
    public function myCoupons(Request $request)
    {
        $user = $request->user();

        $couponBookings = $user->bookings()
            ->whereNotNull('coupon_code')
            ->orderByDesc('id')
            ->get(['id', 'coupon_code', 'booking_type', 'status', 'total', 'created_at']);

        $grouped = $couponBookings->groupBy(function ($booking) {
            return strtoupper(trim((string) $booking->coupon_code));
        });

        $formatted = $grouped->map(function ($bookings, $normalizedCode) {
            $coupon = Coupon::whereRaw('UPPER(TRIM(code)) = ?', [$normalizedCode])->first();

            return [
                'code' => $coupon?->code ?? $normalizedCode,
                'title' => $coupon?->title,
                'subtitle' => $coupon?->subtitle,
                'discount_type' => $coupon?->discount_type,
                'discount_value' => $coupon?->discount_value,
                'max_discount' => $coupon?->max_discount,
                'is_active' => $coupon?->is_active,
                'expires_at' => $coupon?->expires_at?->format('Y-m-d'),
                'used_count' => $bookings->count(),
                'last_used_at' => optional($bookings->first()->created_at)->format('Y-m-d H:i:s'),
                'bookings' => $bookings->map(function ($booking) {
                    return [
                        'booking_id' => $booking->id,
                        'booking_type' => $booking->booking_type,
                        'status' => $booking->status,
                        'total' => $booking->total,
                        'applied_at' => optional($booking->created_at)->format('Y-m-d H:i:s'),
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'total_coupons' => $formatted->count(),
            'coupons' => $formatted,
        ], 200);
    }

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
            'order_amount' => 'required|numeric|min:0',
            'booking_id' => 'nullable|integer|min:1',
        ]);

        $normalizedCode = strtoupper(trim($validated['code']));

        $coupon = Coupon::whereRaw('UPPER(TRIM(code)) = ?', [$normalizedCode])->first();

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

        $user = $request->user();
        $targetBooking = null;

        // If booking_id is provided, attach coupon to that booking (must belong to user).
        if (!empty($validated['booking_id'])) {
            $targetBooking = $user->bookings()
                ->where('id', $validated['booking_id'])
                ->first();

            if (!$targetBooking) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Booking not found for this user'
                ], 404);
            }
        } else {
            // Backward compatibility: auto-attach to latest active booking if available.
            $targetBooking = $user->bookings()
                ->whereIn('status', ['pending', 'finding', 'accepted', 'in_progress'])
                ->orderByDesc('id')
                ->first();
        }

        if ($targetBooking) {
            $targetBooking->update([
                'coupon_code' => $coupon->code,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Coupon applied successfully',
            'coupon' => [
                'code' => $coupon->code,
                'discount_type' => $coupon->discount_type,
                'discount_value' => $coupon->discount_value,
                'max_discount' => $coupon->max_discount,
                'final_discount' => $discount,
                'discounted_total' => round($discountedTotal, 2),
                'applied_to_booking_id' => $targetBooking?->id,
            ],
            'saved_in_booking' => (bool) $targetBooking,
        ], 200);
    }
}
