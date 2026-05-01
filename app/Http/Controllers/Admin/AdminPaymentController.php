<?php

namespace App\Http\Controllers\Admin;

use App\Models\Booking;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminPaymentController extends Controller
{
    /**
     * GET /api/admin/payments
     */
    public function index(Request $request)
    {
        $query = Booking::with('user', 'partner')
            ->where('payment_status', '!=', null)
            ->select('id', 'user_id', 'partner_id', 'total', 'payment_method', 'payment_status', 'created_at');

        if ($request->has('status')) {
            $query->where('payment_status', $request->status);
        }

        if ($request->has('method')) {
            $query->where('payment_method', $request->method);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $sortBy = $request->query('sort_by', 'created_at');
        $query->orderByDesc($sortBy);

        $page = (int) $request->query('page', 1);
        $payments = $query->paginate(20, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $payments->map(fn($p) => [
                'booking_id' => $p->id,
                'customer_name' => $p->user?->name,
                'amount' => round($p->total, 2),
                'payment_method' => $p->payment_method,
                'status' => $p->payment_status,
                'date' => $p->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $payments->total(),
                'current_page' => $payments->currentPage(),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/payments/{booking_id}
     */
    public function show($booking_id)
    {
        $payment = Booking::with('user')->findOrFail($booking_id);

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $payment->id,
                'customer_id' => $payment->user_id,
                'customer_name' => $payment->user->name,
                'amount' => round($payment->total, 2),
                'payment_method' => $payment->payment_method,
                'status' => $payment->payment_status,
                'transaction_id' => $payment->transaction_id ?? 'N/A',
                'date' => $payment->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/payments/daily-summary
     */
    public function dailySummary(Request $request)
    {
        $date = $request->input('date', now()->toDateString());

        $totalPayments = Booking::whereDate('created_at', $date)
            ->where('payment_status', 'paid')
            ->count();

        $totalAmount = Booking::whereDate('created_at', $date)
            ->where('payment_status', 'paid')
            ->sum('total');

        $byMethod = Booking::whereDate('created_at', $date)
            ->where('payment_status', 'paid')
            ->groupBy('payment_method')
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total) as amount')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date,
                'total_transactions' => $totalPayments,
                'total_amount' => round($totalAmount, 2),
                'by_method' => $byMethod->map(fn($m) => [
                    'method' => $m->payment_method,
                    'count' => $m->count,
                    'amount' => round($m->amount, 2),
                ]),
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/payments/{booking_id}/reconcile
     */
    public function reconcile(Request $request, $booking_id)
    {
        $payment = Booking::findOrFail($booking_id);

        $validated = $request->validate([
            'status' => 'required|in:verified,disputed,refunded',
            'notes' => 'nullable|string',
        ]);

        $payment->update([
            'payment_status' => $validated['status'],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $payment->id,
                'payment_status' => $validated['status'],
            ]
        ], 200);
    }

    /**
     * POST /api/admin/payments/process-refund
     */
    public function processRefund(Request $request)
    {
        $validated = $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'refund_amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string',
        ]);

        $payment = Booking::findOrFail($validated['booking_id']);

        if ($payment->payment_status === 'refunded') {
            return response()->json([
                'success' => false,
                'message' => 'Payment already refunded',
            ], 400);
        }

        $refundAmount = min($validated['refund_amount'], $payment->total);

        $payment->update([
            'payment_status' => 'refunded',
        ]);

        // TODO: Process actual refund through payment gateway based on payment_method

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id' => $payment->id,
                'refund_amount' => round($refundAmount, 2),
                'reason' => $validated['reason'],
            ]
        ], 200);
    }
}
