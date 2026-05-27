<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use App\Models\Partner;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminBookingController extends Controller
{
    /**
     * GET /api/admin/bookings
     */
    public function index(Request $request)
    {
        $query = Booking::with('user', 'partner');

        if ($request->has('booking_type')) {
            $query->where('booking_type', $request->booking_type);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from')) {
            $query->whereDate('scheduled_date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('scheduled_date', '<=', $request->date_to);
        }

        $sortBy = $request->query('sort_by', 'created_at');
        $query->orderByDesc($sortBy);

        $page = (int) $request->query('page', 1);
        $bookings = $query->paginate(20, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $bookings->map(fn($b) => [
                'id' => $b->id,
                'customer_name' => $b->user?->name,
                'maid_name' => $b->partner?->name ?? 'Unassigned',
                'status' => $b->status,
                'total' => round($b->total, 2),
                'scheduled_date' => $b->scheduled_date?->format('Y-m-d H:i'),
                'cancellation_reason' => $b->cancellation_reason,
                'cancellation_description' => $b->cancellation_description,
                'created_at' => $b->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $bookings->total(),
                'current_page' => $bookings->currentPage(),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/bookings/{booking_id}
     */
    public function show($booking_id)
    {
        $booking = Booking::with('user', 'partner', 'address')->findOrFail($booking_id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $booking->id,
                'booking_type' => $booking->booking_type,
                'status' => $booking->status,
                'customer' => [
                    'id' => $booking->user->id,
                    'name' => $booking->user->name,
                    'phone' => $booking->user->phone,
                ],
                'maid' => $booking->partner ? [
                    'id' => $booking->partner->id,
                    'name' => $booking->partner->name,
                    'phone' => $booking->partner->phone,
                ] : null,
                'address' => $booking->address?->address ?? 'N/A',
                'scheduled_date' => $booking->scheduled_date?->format('Y-m-d H:i'),
                'total' => round($booking->total, 2),
                'payment_status' => $booking->payment_status,
                'cancellation_reason' => $booking->cancellation_reason,
                'cancellation_description' => $booking->cancellation_description,
                'created_at' => $booking->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/bookings/{booking_id}/cancel
     */
    public function cancel(Request $request, $booking_id)
    {
        $booking = Booking::findOrFail($booking_id);

        $validated = $request->validate([
            'reason' => 'required|string',
            'refund_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        $booking->update([
            'status' => 'cancelled',
            'cancellation_reason' => $validated['reason'],
        ]);

        // Handle refund
        if ($validated['refund_percentage'] ?? 0 > 0) {
            $refundAmount = round($booking->total * $validated['refund_percentage'] / 100, 2);
            // Process refund (implementation depends on payment gateway)
        }

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'cancelled',
                'cancellation_reason' => $booking->cancellation_reason,
                'cancellation_description' => $booking->cancellation_description,
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/bookings/{booking_id}/reassign
     */
    public function reassign(Request $request, $booking_id)
    {
        $booking = Booking::findOrFail($booking_id);

        $validated = $request->validate([
            'partner_id' => 'required|exists:partners,id',
        ]);

        $newMaid = Partner::findOrFail($validated['partner_id']);

        if (!$newMaid->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Maid is not available',
            ], 400);
        }

        $booking->update(['partner_id' => $validated['partner_id']]);

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $booking->id,
                'new_maid_id' => $newMaid->id,
                'new_maid_name' => $newMaid->name,
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/bookings/{booking_id}/complete
     */
    public function complete(Request $request, $booking_id)
    {
        $booking = Booking::findOrFail($booking_id);

        $booking->update([
            'status' => 'completed',
            'service_completed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'completed',
            ]
        ], 200);
    }

    /**
     * GET /api/admin/bookings/history
     */
    public function history(Request $request)
    {
        $query = Booking::with('user', 'partner');

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('partner_id')) {
            $query->where('partner_id', $request->partner_id);
        }

        $history = $query->orderByDesc('created_at')
            ->paginate(50, ['*'], 'page', (int) $request->query('page', 1));

        return response()->json([
            'success' => true,
            'data' => $history->map(fn($b) => [
                'id' => $b->id,
                'status' => $b->status,
                'total' => round($b->total, 2),
                'date' => $b->scheduled_date?->format('Y-m-d'),
                'cancellation_reason' => $b->cancellation_reason,
                'cancellation_description' => $b->cancellation_description,
            ]),
            'pagination' => [
                'total' => $history->total(),
                'current_page' => $history->currentPage(),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/bookings/analytics
     */
    public function analytics(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $totalBookings = Booking::whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $completedBookings = Booking::where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $cancelledBookings = Booking::where('status', 'cancelled')
            ->whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $totalRevenue = Booking::where('status', 'completed')
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$dateFrom, $dateTo])
            ->sum('total');

        return response()->json([
            'success' => true,
            'data' => [
                'period_from' => $dateFrom,
                'period_to' => $dateTo,
                'total_bookings' => $totalBookings,
                'completed_bookings' => $completedBookings,
                'cancelled_bookings' => $cancelledBookings,
                'total_revenue' => round($totalRevenue, 2),
                'completion_rate' => $totalBookings > 0 ? round(($completedBookings / $totalBookings) * 100, 2) : 0,
            ]
        ], 200);
    }
}
