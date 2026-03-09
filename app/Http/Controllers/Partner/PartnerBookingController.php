<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerBookingController extends Controller
{
    /**
     * GET /api/partner/bookings/nearby
     * Returns bookings in 'finding' state within 10km of the partner's current location.
     */
    public function nearbyJobs(Request $request)
    {
        $partner = $request->partner();

        if (!$partner->current_latitude || !$partner->current_longitude) {
            return response()->json([
                'success' => false,
                'message' => 'Please update your location first',
            ], 400);
        }

        $lat = $partner->current_latitude;
        $lng = $partner->current_longitude;

        // Find bookings with 'finding' status where user address is within 10km
        $jobs = Booking::with(['user', 'address', 'services.service'])
            ->join('addresses', 'bookings.address_id', '=', 'addresses.id')
            ->selectRaw("bookings.*, (
                6371 * acos(
                    cos(radians({$lat})) * cos(radians(addresses.latitude))
                    * cos(radians(addresses.longitude) - radians({$lng}))
                    + sin(radians({$lat})) * sin(radians(addresses.latitude))
                )
            ) AS distance")
            ->whereNull('addresses.latitude')
            ->orWhereRaw("(
                6371 * acos(
                    cos(radians({$lat})) * cos(radians(addresses.latitude))
                    * cos(radians(addresses.longitude) - radians({$lng}))
                    + sin(radians({$lat})) * sin(radians(addresses.latitude))
                )
            ) < 10")
            ->where('bookings.status', 'finding')
            ->whereNull('bookings.partner_id')
            ->orderByRaw('distance ASC')
            ->get();

        return response()->json([
            'success' => true,
            'count' => $jobs->count(),
            'data' => $jobs->map(function ($job) {
                return [
                    'booking_id' => $job->id,
                    'booking_type' => $job->booking_type,
                    'customer_name' => $job->user?->name ?? 'Customer',
                    'customer_photo' => $job->user?->photo_url,
                    'address' => $job->address?->address_line1 . ', ' . $job->address?->city,
                    'scheduled_date' => $job->scheduled_date?->format('Y-m-d'),
                    'time_slot' => $job->time_slot,
                    'services' => $job->services->map(fn($s) => [
                        'name' => $s->service?->name ?? 'Service',
                        'quantity' => $s->quantity,
                    ]),
                    'total' => $job->total,
                    'distance_km' => isset($job->distance) ? round($job->distance, 2) : null,
                    'eta_minutes' => isset($job->distance) ? max(5, round($job->distance * 4)) : null,
                    'created_at' => $job->created_at->toDateTimeString(),
                ];
            }),
        ]);
    }

    /**
     * POST /api/partner/bookings/{booking_id}/accept
     * Partner accepts a job. Generates a 4-digit start PIN.
     */
    public function accept(Request $request, $booking_id)
    {
        $partner = $request->partner();

        $booking = Booking::where('id', $booking_id)
            ->whereIn('status', ['finding', 'pending'])
            ->whereNull('partner_id')
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found or already taken'], 404);
        }

        // Generate 4-digit unique PIN
        $startPin = str_pad(random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $booking->update([
            'partner_id' => $partner->id,
            'status' => 'accepted',
            'start_pin' => $startPin,
            'partner_assigned_at' => now(),
        ]);

        // Mark partner as unavailable
        $partner->update(['is_available' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Booking accepted successfully',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'accepted',
                'start_pin' => $startPin,
                'customer_name' => $booking->user?->name,
                'address' => $booking->address?->address_line1 . ', ' . $booking->address?->city,
                'total' => $booking->total,
                'booking_type' => $booking->booking_type,
                'scheduled_date' => $booking->scheduled_date?->format('Y-m-d'),
                'time_slot' => $booking->time_slot,
            ]
        ]);
    }

    /**
     * POST /api/partner/bookings/{booking_id}/reject
     * Partner rejects a job request.
     */
    public function reject(Request $request, $booking_id)
    {
        $partner = $request->partner();

        $booking = Booking::where('id', $booking_id)
            ->where('partner_id', $partner->id)
            ->whereIn('status', ['finding', 'accepted'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        $booking->update([
            'partner_id' => null,
            'status' => 'finding',
            'start_pin' => null,
            'partner_assigned_at' => null,
        ]);

        $partner->update(['is_available' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Booking rejected',
            'data' => ['booking_id' => $booking->id],
        ]);
    }

    /**
     * POST /api/partner/bookings/{booking_id}/verify-pin
     * Partner enters the 4-digit start PIN provided by user to start service timer.
     */
    public function verifyPin(Request $request, $booking_id)
    {
        $partner = $request->partner();

        $request->validate([
            'pin' => 'required|string|size:4',
        ]);

        $booking = Booking::where('id', $booking_id)
            ->where('partner_id', $partner->id)
            ->where('status', 'accepted')
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found or not in accepted state'], 404);
        }

        if ($booking->start_pin !== $request->pin) {
            return response()->json(['success' => false, 'message' => 'Invalid PIN. Please ask the customer for the correct PIN.'], 400);
        }

        $booking->update([
            'status' => 'in_progress',
            'service_started_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'PIN verified! Service started. Timer is running.',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'in_progress',
                'service_started_at' => $booking->service_started_at->toDateTimeString(),
                'customer_name' => $booking->user?->name,
                'address' => $booking->address?->address_line1 . ', ' . $booking->address?->city,
            ]
        ]);
    }

    /**
     * POST /api/partner/bookings/{booking_id}/complete
     * Partner marks the service as complete after finishing the work.
     */
    public function complete(Request $request, $booking_id)
    {
        $partner = $request->partner();

        $booking = Booking::where('id', $booking_id)
            ->where('partner_id', $partner->id)
            ->where('status', 'in_progress')
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found or service not started'], 404);
        }

        $booking->update([
            'status' => 'completed',
            'service_completed_at' => now(),
        ]);

        // Make partner available again and increment jobs
        $partner->increment('total_jobs');
        $partner->update(['is_available' => true]);

        $durationMinutes = null;
        if ($booking->service_started_at) {
            $durationMinutes = round($booking->service_started_at->diffInMinutes(now()));
        }

        return response()->json([
            'success' => true,
            'message' => 'Service marked as complete. Waiting for customer payment.',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'completed',
                'service_started_at' => $booking->service_started_at?->toDateTimeString(),
                'service_completed_at' => now()->toDateTimeString(),
                'duration_minutes' => $durationMinutes,
                'total' => $booking->total,
                'platform_fee' => $booking->platform_fee ?? 10,
            ]
        ]);
    }

    /**
     * PUT /api/partner/location
     * Update partner's current GPS coordinates for live tracking.
     */
    public function updateLocation(Request $request)
    {
        $partner = $request->partner();

        $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $partner->update([
            'current_latitude' => $request->latitude,
            'current_longitude' => $request->longitude,
            'location_updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Location updated',
            'data' => [
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'updated_at' => now()->toDateTimeString(),
            ]
        ]);
    }

    /**
     * GET /api/partner/bookings/my-jobs
     * Returns all active/recent jobs for the partner.
     */
    public function myJobs(Request $request)
    {
        $partner = $request->partner();

        $jobs = Booking::where('partner_id', $partner->id)
            ->with(['user', 'address', 'services.service'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'count' => $jobs->count(),
            'data' => $jobs->map(function ($job) {
                return [
                    'booking_id' => $job->id,
                    'booking_type' => $job->booking_type,
                    'status' => $job->status,
                    'customer_name' => $job->user?->name ?? 'Customer',
                    'address' => $job->address?->address_line1 . ', ' . $job->address?->city,
                    'scheduled_date' => $job->scheduled_date?->format('Y-m-d'),
                    'time_slot' => $job->time_slot,
                    'total' => $job->total,
                    'payment_status' => $job->payment_status,
                    'service_started_at' => $job->service_started_at?->toDateTimeString(),
                    'service_completed_at' => $job->service_completed_at?->toDateTimeString(),
                    'created_at' => $job->created_at->toDateTimeString(),
                ];
            }),
        ]);
    }

    /**
     * GET /api/partner/bookings/{booking_id}
     * Get detail of a specific booking assigned to partner.
     */
    public function show(Request $request, $booking_id)
    {
        $partner = $request->partner();

        $booking = Booking::where('id', $booking_id)
            ->where('partner_id', $partner->id)
            ->with(['user', 'address', 'services.service'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $booking->id,
                'status' => $booking->status,
                'start_pin' => $booking->status === 'accepted' ? $booking->start_pin : null,
                'booking_type' => $booking->booking_type,
                'customer' => [
                    'name' => $booking->user?->name,
                    'phone' => $booking->user?->phone,
                    'photo_url' => $booking->user?->photo_url,
                ],
                'address' => [
                    'full' => $booking->address?->address_line1 . ', ' . $booking->address?->city,
                    'latitude' => $booking->address?->latitude,
                    'longitude' => $booking->address?->longitude,
                ],
                'services' => $booking->services->map(fn($s) => [
                    'name' => $s->service?->name ?? 'Service',
                    'quantity' => $s->quantity,
                    'price' => $s->price,
                ]),
                'pricing' => [
                    'subtotal' => $booking->subtotal,
                    'gst' => $booking->gst,
                    'platform_fee' => $booking->platform_fee ?? 10,
                    'total' => $booking->total,
                ],
                'scheduled_date' => $booking->scheduled_date?->format('Y-m-d'),
                'time_slot' => $booking->time_slot,
                'partner_assigned_at' => $booking->partner_assigned_at?->toDateTimeString(),
                'service_started_at' => $booking->service_started_at?->toDateTimeString(),
                'service_completed_at' => $booking->service_completed_at?->toDateTimeString(),
            ]
        ]);
    }
}
