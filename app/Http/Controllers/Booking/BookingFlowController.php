<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingFlowController extends Controller
{
    /**
     * POST /api/bookings/{id}/find-partner
     * Called right after "Book Now". Sets status to 'finding' and searches for nearby partners.
     * Returns available partners within 10km (sorted by distance).
     */
    public function findPartner(Request $request, $booking_id)
    {
        $user = $request->user();
        $booking = Booking::where('id', $booking_id)->where('user_id', $user->id)->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if (!in_array($booking->status, ['pending'])) {
            return response()->json(['success' => false, 'message' => 'Booking is not in pending state'], 400);
        }

        // Get user address coordinates
        $address = $booking->address;
        if (!$address || !$address->latitude || !$address->longitude) {
            return response()->json(['success' => false, 'message' => 'Booking address has no coordinates'], 400);
        }

        $userLat = $address->latitude;
        $userLng = $address->longitude;

        // Haversine formula: find partners within 10km
        $nearbyPartners = Partner::select('*',
            DB::raw("(
                6371 * acos(
                    cos(radians({$userLat})) * cos(radians(current_latitude))
                    * cos(radians(current_longitude) - radians({$userLng}))
                    + sin(radians({$userLat})) * sin(radians(current_latitude))
                )
            ) AS distance")
        )
        ->whereNotNull('current_latitude')
        ->whereNotNull('current_longitude')
        ->where('is_active', true)
        ->where('is_available', true)
        ->where('is_verified', true)
        ->having('distance', '<', 10)
        ->orderBy('distance', 'asc')
        ->get();

        // Update booking status to 'finding'
        $booking->update(['status' => 'finding']);

        return response()->json([
            'success' => true,
            'message' => 'Searching for nearby partners',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'finding',
                'nearby_partners_count' => $nearbyPartners->count(),
                'nearby_partners' => $nearbyPartners->map(function ($partner) {
                    return [
                        'id' => $partner->id,
                        'name' => $partner->name,
                        'photo_url' => $partner->photo_url,
                        'image_url' => $partner->photo_url,
                        'image' => $partner->photo_url,
                        'rating' => $partner->rating,
                        'reviews_count' => $partner->reviews_count,
                        'total_jobs' => $partner->total_jobs,
                        'experience' => $partner->experience,
                        'distance_km' => round($partner->distance, 2),
                        'eta_minutes' => max(5, round($partner->distance * 4)), // Approx 4 min/km
                    ];
                }),
            ]
        ]);
    }

    /**
     * GET /api/bookings/{id}/status
     * Polling endpoint - returns current booking status, partner info when accepted.
     */
    public function status(Request $request, $booking_id)
    {
        $user = $request->user();
        $booking = Booking::where('id', $booking_id)->where('user_id', $user->id)
            ->with(['address', 'services.service', 'partner'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        $data = [
            'booking_id' => $booking->id,
            'status' => $booking->status,
            'booking_type' => $booking->booking_type,
            'total' => $booking->total,
            'tip_amount' => $booking->tip_amount ?? 0,
            'platform_fee' => $booking->platform_fee ?? 10,
            'payment_status' => $booking->payment_status ?? 'pending',
        ];

        // When partner has accepted - include partner details and start PIN
        if (in_array($booking->status, ['accepted', 'in_progress'])) {
            $partner = $booking->partner;
            if ($partner) {
                $data['partner'] = [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'photo_url' => $partner->photo_url,
                    'image_url' => $partner->photo_url,
                    'image' => $partner->photo_url,
                    'rating' => $partner->rating,
                    'reviews_count' => $partner->reviews_count,
                    'experience' => $partner->experience,
                    'total_jobs' => $partner->total_jobs,
                    'phone' => $partner->phone,
                    'current_latitude' => $partner->current_latitude,
                    'current_longitude' => $partner->current_longitude,
                ];
            }
            $data['start_pin'] = $booking->start_pin;
            $data['partner_assigned_at'] = $booking->partner_assigned_at?->toDateTimeString();
        }

        if ($booking->status === 'in_progress') {
            $data['service_started_at'] = $booking->service_started_at?->toDateTimeString();
        }

        if ($booking->status === 'completed') {
            $data['service_started_at'] = $booking->service_started_at?->toDateTimeString();
            $data['service_completed_at'] = $booking->service_completed_at?->toDateTimeString();
            $data['payment_method'] = $booking->payment_method;
        }

        if ($booking->status === 'cancelled') {
            $data['cancellation_reason'] = $booking->cancellation_reason;
            $data['cancellation_description'] = $booking->cancellation_description;
        }

        // Address info
        if ($booking->address) {
            $data['address'] = $booking->address->full_address ?? ($booking->address->address_line1 . ', ' . $booking->address->city);
        }

        // Service summary
        $data['services'] = $booking->services->map(function ($bs) {
            return [
                'name' => $bs->service?->name ?? $bs->service_name ?? 'Service',
                'quantity' => $bs->quantity,
                'price' => $bs->price,
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * GET /api/bookings/{id}/track
     * Returns partner's current GPS location for live tracking.
     */
    public function track(Request $request, $booking_id)
    {
        $user = $request->user();
        $booking = Booking::where('id', $booking_id)->where('user_id', $user->id)
            ->with('partner')
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if (!in_array($booking->status, ['accepted', 'in_progress'])) {
            return response()->json(['success' => false, 'message' => 'Tracking is only available when partner is assigned'], 400);
        }

        $partner = $booking->partner;
        if (!$partner) {
            return response()->json(['success' => false, 'message' => 'No partner assigned yet'], 400);
        }

        // Calculate ETA using haversine if user address has coordinates
        $etaMinutes = null;
        $distanceKm = null;
        if ($booking->address && $booking->address->latitude && $partner->current_latitude) {
            $distanceKm = $this->haversineDistance(
                $booking->address->latitude, $booking->address->longitude,
                $partner->current_latitude, $partner->current_longitude
            );
            $etaMinutes = max(1, round($distanceKm * 4));
        }

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $booking->id,
                'status' => $booking->status,
                'partner' => [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'photo_url' => $partner->photo_url,
                    'image_url' => $partner->photo_url,
                    'image' => $partner->photo_url,
                    'current_latitude' => $partner->current_latitude,
                    'current_longitude' => $partner->current_longitude,
                    'location_updated_at' => $partner->location_updated_at?->toDateTimeString(),
                ],
                'distance_km' => $distanceKm ? round($distanceKm, 2) : null,
                'eta_minutes' => $etaMinutes,
                'destination' => [
                    'latitude' => $booking->address?->latitude,
                    'longitude' => $booking->address?->longitude,
                    'address' => $booking->address?->full_address ?? $booking->address?->address_line1,
                ],
            ]
        ]);
    }

    /**
     * POST /api/bookings/{id}/cancel
     * Cancel a booking with a reason. If reason is 'other', description is required.
     */
    public function cancel(Request $request, $booking_id)
    {
        $user = $request->user();
        $booking = Booking::where('id', $booking_id)->where('user_id', $user->id)->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if (in_array($booking->status, ['completed', 'cancelled'])) {
            return response()->json(['success' => false, 'message' => 'Booking cannot be cancelled'], 400);
        }

        $validReasons = [
            'change_of_plans',
            'booked_by_mistake',
            'maid_arriving_late',
            'no_longer_need_service',
            'found_another_service',
            'price_related_issue',
            'other',
        ];

        $request->validate([
            'reason' => 'required|in:' . implode(',', $validReasons),
            'description' => 'required_if:reason,other|nullable|string|min:10|max:500',
        ], [
            'description.required_if' => 'Please provide a description when selecting "Other" as the reason.',
        ]);

        $booking->update([
            'status' => 'cancelled',
            'cancellation_reason' => $request->reason,
            'cancellation_description' => $request->description,
        ]);

        // If a partner was assigned, make them available again
        if ($booking->partner_id) {
            Partner::where('id', $booking->partner_id)->update(['is_available' => true]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'cancelled',
                'reason' => $booking->cancellation_reason,
            ]
        ]);
    }

    /**
     * POST /api/bookings/{id}/tip
     * Add a tip to the booking before payment.
     */
    public function addTip(Request $request, $booking_id)
    {
        $user = $request->user();
        $booking = Booking::where('id', $booking_id)->where('user_id', $user->id)->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($booking->payment_status === 'paid') {
            return response()->json(['success' => false, 'message' => 'Booking is already paid'], 400);
        }

        $request->validate([
            'tip_amount' => 'required|numeric|min:0|max:500',
        ]);

        $booking->update(['tip_amount' => $request->tip_amount]);

        $grandTotal = $booking->total + ($request->tip_amount) + ($booking->platform_fee ?? 10);

        return response()->json([
            'success' => true,
            'message' => 'Tip added successfully',
            'data' => [
                'booking_id' => $booking->id,
                'subtotal' => $booking->subtotal,
                'gst' => $booking->gst,
                'platform_fee' => $booking->platform_fee ?? 10,
                'tip_amount' => (float)$request->tip_amount,
                'total_payable' => round($grandTotal, 2),
            ]
        ]);
    }

    /**
     * POST /api/bookings/{id}/pay
     * Initiates payment — redirects to the appropriate sub-flow.
     *
     * For upi/card  → use POST /api/bookings/{id}/payment/create-order  (Razorpay)
     *                  then POST /api/bookings/{id}/payment/verify       (Razorpay)
     * For cash      → use POST /api/bookings/{id}/payment/cash
     *
     * This endpoint is kept for backward compatibility and returns guidance.
     */
    public function pay(Request $request, $booking_id)
    {
        $request->validate([
            'payment_method' => 'required|in:upi,card,cash',
        ]);

        if ($request->payment_method === 'cash') {
            return app(\App\Http\Controllers\Payment\PaymentController::class)
                ->cashPayment($request, $booking_id);
        }

        // For upi/card, tell client to use Razorpay flow
        return response()->json([
            'success' => false,
            'message' => 'For UPI/Card payments, use the Razorpay flow.',
            'instructions' => [
                'step_1' => 'POST /api/bookings/' . $booking_id . '/payment/create-order  →  get razorpay_order_id',
                'step_2' => 'Open Razorpay Checkout on frontend with the order_id',
                'step_3' => 'POST /api/bookings/' . $booking_id . '/payment/verify  →  send razorpay_payment_id & signature',
            ],
        ], 422);
    }

    // Haversine distance calculation (km)
    private function haversineDistance($lat1, $lng1, $lat2, $lng2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
