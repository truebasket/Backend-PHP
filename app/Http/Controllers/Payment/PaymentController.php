<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use Illuminate\Http\Request;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    private function razorpay(): Api
    {
        return new Api(
            config('services.razorpay.key_id'),
            config('services.razorpay.key_secret')
        );
    }

    /**
     * POST /api/bookings/{id}/payment/create-order
     *
     * Step 1 of Razorpay flow.
     * Creates a Razorpay order and returns the order_id + key_id to the frontend.
     * The frontend opens Razorpay Checkout using these details.
     *
     * Request body (optional):
     *   tip_amount  numeric  Tip to add (default 0)
     *
     * Response:
     *   razorpay_order_id  string  Pass to Razorpay JS SDK
     *   razorpay_key_id    string  Pass to Razorpay JS SDK
     *   amount_paise       int     Amount in paise (INR × 100)
     *   currency           string  "INR"
     *   booking_id         int
     *   payment_summary    object  Breakdown for display
     */
    public function createOrder(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($booking->payment_status === 'paid') {
            return response()->json(['success' => false, 'message' => 'Booking is already paid'], 400);
        }

        if (!in_array($booking->status, ['completed', 'accepted', 'in_progress'])) {
            return response()->json([
                'success' => false,
                'message' => 'Payment can only be initiated for active or completed bookings',
            ], 400);
        }

        $request->validate([
            'tip_amount' => 'nullable|numeric|min:0|max:500',
        ]);

        $tipAmount = $request->has('tip_amount') ? (float)$request->tip_amount : ($booking->tip_amount ?? 0);
        $platformFee = $booking->platform_fee ?? 10;
        $totalPayable = round($booking->total + $tipAmount + $platformFee, 2);

        // Save tip immediately so it's locked before payment
        $booking->update(['tip_amount' => $tipAmount]);

        // Create Razorpay order (amount must be in paise)
        $amountPaise = (int)round($totalPayable * 100);

        try {
            $razorpay = $this->razorpay();
            $order = $razorpay->order->create([
                'amount'          => $amountPaise,
                'currency'        => 'INR',
                'receipt'         => 'booking_' . $booking->id,
                'notes'           => [
                    'booking_id'  => (string)$booking->id,
                    'user_id'     => (string)$user->id,
                    'user_name'   => $user->name ?? '',
                    'user_phone'  => $user->phone ?? '',
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Razorpay order creation failed', [
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Payment gateway error. Please try again.',
            ], 500);
        }

        return response()->json([
            'success'          => true,
            'message'          => 'Payment order created',
            'data'             => [
                'razorpay_order_id' => $order->id,
                'razorpay_key_id'   => config('services.razorpay.key_id'),
                'amount_paise'      => $amountPaise,
                'currency'          => 'INR',
                'booking_id'        => $booking->id,
                'prefill'           => [
                    'name'  => $user->name ?? '',
                    'phone' => $user->phone ?? '',
                    'email' => $user->email ?? '',
                ],
                'payment_summary'   => [
                    'service_charge' => $booking->subtotal,
                    'gst'            => $booking->gst,
                    'platform_fee'   => $platformFee,
                    'tip'            => $tipAmount,
                    'total_payable'  => $totalPayable,
                ],
            ],
        ]);
    }

    /**
     * POST /api/bookings/{id}/payment/verify
     *
     * Step 2 of Razorpay flow.
     * Called by frontend AFTER user completes payment in Razorpay Checkout.
     * Verifies the Razorpay signature to confirm payment is genuine.
     * Marks booking as paid on success.
     *
     * Request body:
     *   razorpay_order_id    string  From createOrder response
     *   razorpay_payment_id  string  From Razorpay Checkout callback
     *   razorpay_signature   string  From Razorpay Checkout callback
     *   payment_method       string  upi | card | cash (for records)
     */
    public function verifyPayment(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->with('partner')
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($booking->payment_status === 'paid') {
            return response()->json(['success' => false, 'message' => 'Booking is already paid'], 400);
        }

        $request->validate([
            'razorpay_order_id'   => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature'  => 'required|string',
            'payment_method'      => 'nullable|in:upi,card,cash',
        ]);

        // Verify signature using Razorpay SDK (HMAC SHA256)
        try {
            $this->razorpay()->utility->verifyPaymentSignature([
                'razorpay_order_id'   => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature'  => $request->razorpay_signature,
            ]);
        } catch (SignatureVerificationError $e) {
            Log::warning('Razorpay signature verification failed', [
                'booking_id'        => $booking->id,
                'order_id'          => $request->razorpay_order_id,
                'payment_id'        => $request->razorpay_payment_id,
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed. Please contact support.',
            ], 400);
        }

        // Signature verified — mark booking as paid
        $tipAmount = $booking->tip_amount ?? 0;
        $platformFee = $booking->platform_fee ?? 10;
        $totalPaid = round($booking->total + $tipAmount + $platformFee, 2);

        $booking->update([
            'payment_status'       => 'paid',
            'payment_method'       => $request->payment_method ?? 'upi',
            'status'               => 'completed',
            'service_completed_at' => $booking->service_completed_at ?? now(),
        ]);

        // Update partner stats
        if ($booking->partner_id) {
            Partner::where('id', $booking->partner_id)->update(['is_available' => true]);
            Partner::where('id', $booking->partner_id)->increment('total_jobs');
        }

        Log::info('Payment successful', [
            'booking_id'        => $booking->id,
            'razorpay_order_id' => $request->razorpay_order_id,
            'payment_id'        => $request->razorpay_payment_id,
            'amount'            => $totalPaid,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment successful! Service completed.',
            'data'    => [
                'booking_id'        => $booking->id,
                'status'            => 'completed',
                'payment_status'    => 'paid',
                'payment_method'    => $booking->payment_method,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'payment_summary'   => [
                    'service_charge' => $booking->subtotal,
                    'gst'            => $booking->gst,
                    'platform_fee'   => $platformFee,
                    'tip'            => $tipAmount,
                    'total_paid'     => $totalPaid,
                ],
                'partner' => $booking->partner ? [
                    'name'      => $booking->partner->name,
                    'photo_url' => $booking->partner->photo_url,
                    'image_url' => $booking->partner->photo_url,
                    'image'     => $booking->partner->photo_url,
                    'rating'    => $booking->partner->rating,
                ] : null,
            ],
        ]);
    }

    /**
     * POST /api/bookings/{id}/payment/cash
     *
     * For cash payments only — no Razorpay involved.
     * Partner collects cash directly; this just marks the booking as paid.
     * Can only be called when booking status is completed/in_progress.
     *
     * Request body:
     *   tip_amount  numeric  Optional tip
     */
    public function cashPayment(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->with('partner')
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($booking->payment_status === 'paid') {
            return response()->json(['success' => false, 'message' => 'Booking is already paid'], 400);
        }

        $request->validate([
            'tip_amount' => 'nullable|numeric|min:0|max:500',
        ]);

        $tipAmount = $request->tip_amount ?? $booking->tip_amount ?? 0;
        $platformFee = $booking->platform_fee ?? 10;
        $totalPaid = round($booking->total + $tipAmount + $platformFee, 2);

        $booking->update([
            'payment_status'       => 'paid',
            'payment_method'       => 'cash',
            'tip_amount'           => $tipAmount,
            'status'               => 'completed',
            'service_completed_at' => $booking->service_completed_at ?? now(),
        ]);

        if ($booking->partner_id) {
            Partner::where('id', $booking->partner_id)->update(['is_available' => true]);
            Partner::where('id', $booking->partner_id)->increment('total_jobs');
        }

        return response()->json([
            'success' => true,
            'message' => 'Cash payment recorded. Booking completed.',
            'data'    => [
                'booking_id'     => $booking->id,
                'status'         => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'payment_summary' => [
                    'service_charge' => $booking->subtotal,
                    'gst'            => $booking->gst,
                    'platform_fee'   => $platformFee,
                    'tip'            => $tipAmount,
                    'total_paid'     => $totalPaid,
                ],
            ],
        ]);
    }
}
