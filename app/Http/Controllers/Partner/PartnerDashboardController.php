<?php

namespace App\Http\Controllers\Partner;

use App\Models\Partner;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Carbon\Carbon;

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

        // Preview: latest 3 pending job requests
        $jobRequests = Booking::where('partner_id', $partner->id)
            ->where('status', 'pending')
            ->with(['user', 'services.service'])
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->map(fn ($b) => [
                'id'             => $b->id,
                'customer_name'  => $b->user?->name ?? 'User',
                'customer_photo' => $b->user?->photo_url,
                'service_name'   => $this->getServiceName($b),
                'service_tags'   => $this->getServiceTags($b),
                'price'          => round($b->subtotal, 2),
                'location'       => $b->location ?? 'Not specified',
                'duration'       => $b->duration ?? '2 hrs',
                'booking_date'   => $b->scheduled_date ?? $b->booking_date ?? null,
                'booking_time'   => $b->time_slot ?? $b->booking_time ?? null,
                'status'         => 'pending',
            ]);

        // Preview: next 3 upcoming confirmed/in-progress jobs
        $upcomingJobs = Booking::where('partner_id', $partner->id)
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->with(['user', 'services.service'])
            ->orderBy('scheduled_date', 'asc')
            ->orderBy('time_slot', 'asc')
            ->limit(3)
            ->get()
            ->map(fn ($b) => [
                'id'           => $b->id,
                'day_label'    => $b->scheduled_date ? strtoupper(
                                    (\Carbon\Carbon::parse($b->scheduled_date))->format('D')
                                ) : ($b->booking_date ? strtoupper(($b->booking_date instanceof \Carbon\Carbon) ? $b->booking_date->format('D') : (\Carbon\Carbon::parse($b->booking_date))->format('D')) : null),
                'date'         => $b->scheduled_date ? (\Carbon\Carbon::parse($b->scheduled_date))->format('Y-m-d') : ($b->booking_date ? (($b->booking_date instanceof \Carbon\Carbon) ? $b->booking_date->format('Y-m-d') : (\Carbon\Carbon::parse($b->booking_date))->format('Y-m-d')) : null),
                'time'         => $b->time_slot ?? $b->booking_time ?? null,
                'service_name' => $this->getServiceName($b),
                'location'     => $b->location ?? 'Not specified',
                'customer_name'=> $b->user?->name ?? 'User',
                'status'       => ucfirst(str_replace('_', ' ', $b->status)),
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'greeting' => 'Welcome Back, Hello, ' . ($partner->name ?? 'Partner'),
                'profile' => [
                    'name'        => $partner->name,
                    'photo_url'   => $partner->photo_url,
                    'is_verified' => $partner->is_verified
                ],
                'stats' => [
                    'rating'          => $rating,
                    'reviews_count'   => $reviewsCount,
                    'total_jobs'      => $totalJobs,
                    'earnings_today'  => round($todayEarnings, 2),
                    'response_rate'   => 95,
                    'acceptance_rate' => 92
                ],
                'verification_status' => [
                    'is_verified'              => $partner->is_verified,
                    'is_professional_complete' => $partner->is_professional_complete,
                    'is_id_verified'           => $partner->is_id_verified,
                    'profile_submitted'        => (bool) $partner->profile_submitted,
                    'status'                   => $partner->is_verified
                        ? 'verified'
                        : ($partner->profile_submitted ? 'pending' : 'incomplete'),
                    'banner'                   => $partner->is_verified
                        ? null
                        : ($partner->profile_submitted
                            ? ['type' => 'warning', 'title' => 'Verification Pending', 'message' => 'Our team is reviewing your documents. It usually takes 12-24 hours.']
                            : null
                        )
                ],
                'new_job_requests' => [
                    'count' => $jobRequests->count(),
                    'items' => $jobRequests,
                ],
                'upcoming_jobs' => [
                    'count' => $upcomingJobs->count(),
                    'items' => $upcomingJobs,
                ],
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
            ->with(['user', 'services.service'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'booking_id' => $booking->id,
                    'customer_name' => $booking->user?->name ?? 'User',
                    'customer_photo' => $booking->user?->photo_url,
                    'service_name' => $this->getServiceName($booking),
                    'price' => round($booking->subtotal, 2),
                    'location' => $booking->location ?? 'Not specified',
                    'duration' => $booking->duration ?? '2 hrs',
                    'requested_date' => $booking->scheduled_date ?? $booking->booking_date ?? null,
                    'requested_time' => $booking->time_slot ?? $booking->booking_time ?? null,
                    'starts_in' => $booking->scheduled_date ?? $booking->booking_date, // Calculate from booking date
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
            ->with(['user', 'services.service'])
            ->orderBy('scheduled_date', 'asc')
            ->orderBy('time_slot', 'asc')
            ->get()
            ->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'booking_id' => $booking->id,
                    'date' => $booking->scheduled_date ? (\Carbon\Carbon::parse($booking->scheduled_date))->format('Y-m-d') : ($booking->booking_date ? (($booking->booking_date instanceof \Carbon\Carbon) ? $booking->booking_date->format('Y-m-d') : (\Carbon\Carbon::parse($booking->booking_date))->format('Y-m-d')) : null),
                    'day' => $booking->scheduled_date ? (\Carbon\Carbon::parse($booking->scheduled_date))->format('D') : ($booking->booking_date ? (($booking->booking_date instanceof \Carbon\Carbon) ? $booking->booking_date->format('D') : (\Carbon\Carbon::parse($booking->booking_date))->format('D')) : null),
                    'time' => $booking->time_slot ?? $booking->booking_time ?? null,
                    'service_name' => $this->getServiceName($booking),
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

        // Accept unassigned bookings (partner_id IS NULL) with pending/finding status
        $booking = Booking::where('id', $validated['booking_id'])
            ->whereNull('partner_id')
            ->whereIn('status', ['pending', 'finding'])
            ->firstOrFail();

        $booking->update([
            'status' => 'accepted',
            'partner_id' => $partner->id,
            'partner_assigned_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job request accepted successfully',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'accepted'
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

        // Reject unassigned bookings (partner_id IS NULL) with pending/finding status
        $booking = Booking::where('id', $validated['booking_id'])
            ->whereNull('partner_id')
            ->whereIn('status', ['pending', 'finding'])
            ->firstOrFail();

        $booking->update([
            'status' => 'cancelled'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Job request rejected successfully',
            'data' => [
                'booking_id' => $booking->id,
                'status' => 'cancelled'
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

    /**
     * My Earnings page summary + weekly overview + recent payments
     * GET /api/partner/earnings
     */
    public function getEarningsOverview(Request $request)
    {
        $partner = $request->partner();

        $today = Carbon::today();
        $weekStart = Carbon::now()->startOfWeek();
        $weekEnd = Carbon::now()->endOfWeek();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $baseQuery = Booking::where('partner_id', $partner->id)
            ->where('status', 'completed')
            ->where('payment_status', 'paid');

        $totalBalance = (clone $baseQuery)->sum('total');
        $thisWeek = (clone $baseQuery)
            ->whereBetween('service_completed_at', [$weekStart, $weekEnd])
            ->sum('total');
        $thisMonth = (clone $baseQuery)
            ->whereBetween('service_completed_at', [$monthStart, $monthEnd])
            ->sum('total');

        $dailyMap = (clone $baseQuery)
            ->whereBetween('service_completed_at', [$weekStart, $weekEnd])
            ->selectRaw('DATE(service_completed_at) as day, SUM(total) as amount')
            ->groupBy('day')
            ->pluck('amount', 'day');

        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $weekly = [];
        $maxAmount = 0;
        foreach ($days as $i => $label) {
            $date = (clone $weekStart)->addDays($i)->toDateString();
            $amount = round((float) ($dailyMap[$date] ?? 0), 2);
            $weekly[] = [
                'day' => $label,
                'date' => $date,
                'amount' => $amount,
            ];
            $maxAmount = max($maxAmount, $amount);
        }

        // Add normalized bar ratio to help frontend draw chart quickly.
        $weekly = collect($weekly)->map(function ($row) use ($maxAmount) {
            $row['bar_ratio'] = $maxAmount > 0 ? round($row['amount'] / $maxAmount, 3) : 0;
            return $row;
        })->values();

        $recentPayments = (clone $baseQuery)
            ->with(['user', 'services.service'])
            ->orderByDesc('service_completed_at')
            ->limit(10)
            ->get()
            ->map(function ($booking) {
                $serviceName = $booking->services->map(fn($s) => $s->service?->name ?? 'Service')->implode(' + ');

                return [
                    'booking_id' => $booking->id,
                    'service_name' => $serviceName ?: 'Service',
                    'customer_name' => $booking->user?->name ?? 'Customer',
                    'paid_on' => $booking->service_completed_at?->format('d M Y'),
                    'amount' => round($booking->total, 2),
                    'currency' => '₹',
                    'payment_method' => $booking->payment_method,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_balance' => round($totalBalance, 2),
                    'this_week' => round($thisWeek, 2),
                    'this_month' => round($thisMonth, 2),
                    'currency' => '₹',
                ],
                'weekly_earnings_overview' => $weekly,
                'recent_payments' => [
                    'count' => $recentPayments->count(),
                    'items' => $recentPayments,
                ],
            ]
        ]);
    }

    /**
     * Paginated list for "View all" on Recent Payments section.
     * GET /api/partner/earnings/recent-payments
     */
    public function getRecentPayments(Request $request)
    {
        $partner = $request->partner();
        $limit = (int) $request->query('limit', 20);
        $page = (int) $request->query('page', 1);

        $payments = Booking::where('partner_id', $partner->id)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->with(['user', 'services.service'])
            ->orderByDesc('service_completed_at')
            ->paginate($limit, ['*'], 'page', $page);

        $items = collect($payments->items())->map(function ($booking) {
            $serviceName = $booking->services->map(fn($s) => $s->service?->name ?? 'Service')->implode(' + ');

            return [
                'booking_id' => $booking->id,
                'service_name' => $serviceName ?: 'Service',
                'customer_name' => $booking->user?->name ?? 'Customer',
                'paid_on' => $booking->service_completed_at?->format('d M Y'),
                'amount' => round($booking->total, 2),
                'currency' => '₹',
                'payment_method' => $booking->payment_method,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $items,
            'pagination' => [
                'from' => $payments->firstItem(),
                'to' => $payments->lastItem(),
                'total' => $payments->total(),
                'per_page' => $payments->perPage(),
                'current_page' => $payments->currentPage(),
                'last_page' => $payments->lastPage(),
            ]
        ]);
    }

    private function getServiceName(Booking $booking): string
    {
        $serviceName = $booking->services->map(fn($s) => $s->service?->name ?? 'Service')->implode(' + ');

        return $serviceName ?: 'Service';
    }

    private function getServiceTags(Booking $booking): array
    {
        return $booking->services
            ->map(fn($s) => $s->service?->name)
            ->filter()
            ->values()
            ->all();
    }
}
