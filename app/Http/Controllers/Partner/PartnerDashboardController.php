<?php

namespace App\Http\Controllers\Partner;

use App\Models\Partner;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PartnerDashboardController extends Controller
{
    /**
     * Get partner dashboard with stats
     */
    public function getDashboard(Request $request)
    {
        $partner = $request->partner();

        // Calculate today's earnings (from completed bookings today)
        $todayEarnings = Booking::where('partner_id', $partner->id)
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('subtotal');

        // Get rating details
        $rating = round($partner->rating ?? 0, 1);
        $reviewsCount = $partner->reviews_count ?? 0;
        $totalJobs = $partner->total_jobs ?? 0;

        return response()->json([
            'success' => true,
            'data' => [
                'greeting' => 'Hello, ' . ($partner->name ?? 'Partner'),
                'profile' => [
                    'name' => $partner->name,
                    'photo_url' => $partner->photo_url,
                    'is_verified' => $partner->is_verified
                ],
                'stats' => [
                    'rating' => $rating,
                    'reviews_count' => $reviewsCount,
                    'total_jobs' => $totalJobs,
                    'earnings_today' => round($todayEarnings, 2),
                    'response_rate' => 95, // Can be calculated from bookings
                    'acceptance_rate' => 92 // Can be calculated from bookings
                ],
                'verification_status' => [
                    'is_verified' => $partner->is_verified,
                    'is_professional_complete' => $partner->is_professional_complete,
                    'is_id_verified' => $partner->is_id_verified
                ]
            ]
        ]);
    }

    /**
     * Get new job requests (pending bookings)
     */
    public function getJobRequests(Request $request)
    {
        $partner = $request->partner();

        // Get pending bookings for this partner
        $jobRequests = Booking::where('partner_id', $partner->id)
            ->where('status', 'pending')
            ->with(['user', 'service'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'booking_id' => $booking->id,
                    'customer_name' => $booking->user?->name ?? 'User',
                    'customer_photo' => $booking->user?->photo_url,
                    'service_name' => $booking->service?->name ?? 'Service',
                    'price' => round($booking->subtotal, 2),
                    'location' => $booking->location ?? 'Not specified',
                    'duration' => $booking->duration ?? '2 hrs',
                    'requested_date' => $booking->booking_date,
                    'requested_time' => $booking->booking_time,
                    'starts_in' => $booking->booking_date, // Calculate from booking date
                    'status' => 'pending'
                ];
            });

        return response()->json([
            'success' => true,
            'count' => count($jobRequests),
            'data' => $jobRequests
        ]);
    }

    /**
     * Get upcoming/confirmed jobs
     */
    public function getUpcomingJobs(Request $request)
    {
        $partner = $request->partner();

        // Get confirmed bookings for this partner
        $upcomingJobs = Booking::where('partner_id', $partner->id)
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->with(['user', 'service'])
            ->orderBy('booking_date', 'asc')
            ->orderBy('booking_time', 'asc')
            ->get()
            ->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'booking_id' => $booking->id,
                    'date' => $booking->booking_date->format('Y-m-d'),
                    'day' => $booking->booking_date->format('D'),
                    'time' => $booking->booking_time,
                    'service_name' => $booking->service?->name ?? 'Service',
                    'location' => $booking->location ?? 'Not specified',
                    'customer_name' => $booking->user?->name ?? 'User',
                    'customer_photo' => $booking->user?->photo_url,
                    'address' => $booking->address?->full_address ?? 'Address not available',
                    'price' => round($booking->subtotal, 2),
                    'status' => $booking->status === 'confirmed' ? 'Confirmed' : 'In Progress',
                    'status_color' => $booking->status === 'confirmed' ? 'green' : 'blue'
                ];
            });

        return response()->json([
            'success' => true,
            'count' => count($upcomingJobs),
            'data' => $upcomingJobs
        ]);
    }

    /**
     * Accept job request
     */
    public function acceptJobRequest(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id'
        ]);

        $partner = $request->partner();

        $booking = Booking::where('id', $validated['booking_id'])
            ->where('partner_id', $partner->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $booking->update([
            'status' => 'confirmed',
            'confirmed_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job request accepted successfully',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'confirmed'
            ]
        ]);
    }

    /**
     * Reject job request
     */
    public function rejectJobRequest(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|integer|exists:bookings,id',
            'reason' => 'nullable|string|max:255'
        ]);

        $partner = $request->partner();

        $booking = Booking::where('id', $validated['booking_id'])
            ->where('partner_id', $partner->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $booking->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['reason'] ?? null,
            'rejected_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job request rejected successfully',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'rejected'
            ]
        ]);
    }

    /**
     * Get earnings today
     */
    public function getEarningsToday(Request $request)
    {
        $partner = $request->partner();

        $todayEarnings = Booking::where('partner_id', $partner->id)
            ->whereDate('created_at', today())
            ->where('status', 'completed')
            ->sum('subtotal');

        return response()->json([
            'success' => true,
            'data' => [
                'earnings_today' => round($todayEarnings, 2),
                'currency' => '₹'
            ]
        ]);
    }
}
