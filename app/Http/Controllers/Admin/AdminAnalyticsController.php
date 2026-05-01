<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Partner;
use App\Models\Booking;
use App\Models\Complaint;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminAnalyticsController extends Controller
{
    /**
     * GET /api/admin/analytics/dashboard
     */
    public function dashboard(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $totalUsers = User::count();
        $totalMaids = Partner::count();
        $activeBookings = Booking::where('status', 'in_progress')->count();
        $totalRevenue = Booking::where('status', 'completed')
            ->where('payment_status', 'paid')
            ->sum('total');

        return response()->json([
            'success' => true,
            'data' => [
                'total_users' => $totalUsers,
                'total_maids' => $totalMaids,
                'active_bookings' => $activeBookings,
                'total_revenue' => round($totalRevenue, 2),
                'period_from' => $dateFrom,
                'period_to' => $dateTo,
            ]
        ], 200);
    }

    /**
     * GET /api/admin/analytics/growth
     */
    public function growth(Request $request)
    {
        $days = (int) $request->input('days', 30);

        $userGrowth = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $count = User::whereDate('created_at', $date)->count();
            $userGrowth[] = [
                'date' => $date,
                'count' => $count,
            ];
        }

        $maidGrowth = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $count = Partner::whereDate('created_at', $date)->count();
            $maidGrowth[] = [
                'date' => $date,
                'count' => $count,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user_growth' => $userGrowth,
                'maid_growth' => $maidGrowth,
            ]
        ], 200);
    }

    /**
     * GET /api/admin/analytics/revenue
     */
    public function revenue(Request $request)
    {
        $days = (int) $request->input('days', 30);

        $revenueData = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $amount = Booking::where('status', 'completed')
                ->where('payment_status', 'paid')
                ->whereDate('service_completed_at', $date)
                ->sum('total');
            $revenueData[] = [
                'date' => $date,
                'amount' => round($amount, 2),
            ];
        }

        $totalRevenue = Booking::where('status', 'completed')
            ->where('payment_status', 'paid')
            ->sum('total');

        return response()->json([
            'success' => true,
            'data' => [
                'revenue_trend' => $revenueData,
                'total_revenue' => round($totalRevenue, 2),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/analytics/bookings
     */
    public function bookings(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $totalBookings = Booking::whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $completedBookings = Booking::where('status', 'completed')
            ->whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $cancelledBookings = Booking::where('status', 'cancelled')
            ->whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $incompletedBookings = Booking::whereIn('status', ['pending', 'in_progress'])
            ->whereBetween('created_at', [$dateFrom, $dateTo])->count();

        return response()->json([
            'success' => true,
            'data' => [
                'period_from' => $dateFrom,
                'period_to' => $dateTo,
                'total_bookings' => $totalBookings,
                'completed_bookings' => $completedBookings,
                'cancelled_bookings' => $cancelledBookings,
                'incomplete_bookings' => $incompletedBookings,
                'completion_rate' => $totalBookings > 0 ? round(($completedBookings / $totalBookings) * 100, 2) : 0,
            ]
        ], 200);
    }

    /**
     * GET /api/admin/analytics/complaints
     */
    public function complaints(Request $request)
    {
        $dateFrom = $request->input('date_from', now()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', now()->toDateString());

        $totalComplaints = Complaint::whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $resolvedComplaints = Complaint::where('status', 'resolved')
            ->whereBetween('created_at', [$dateFrom, $dateTo])->count();
        $pendingComplaints = Complaint::whereIn('status', ['open', 'assigned'])
            ->whereBetween('created_at', [$dateFrom, $dateTo])->count();

        $byType = Complaint::whereBetween('created_at', [$dateFrom, $dateTo])
            ->groupBy('type')
            ->selectRaw('type, COUNT(*) as count')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'period_from' => $dateFrom,
                'period_to' => $dateTo,
                'total_complaints' => $totalComplaints,
                'resolved_complaints' => $resolvedComplaints,
                'pending_complaints' => $pendingComplaints,
                'by_type' => $byType->map(fn($c) => [
                    'type' => $c->type,
                    'count' => $c->count,
                ]),
            ]
        ], 200);
    }
}
