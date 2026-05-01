<?php

namespace App\Http\Controllers\Booking;

use App\Models\Booking;
use App\Models\BookingService;
use App\Models\UserMember;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;

class BookingController extends Controller
{
    public function instant(Request $request)
    {
        $validated = $request->validate([
            'address_id' => 'required|exists:addresses,id',
            'coupon_code' => 'nullable|string|max:50',
            'services' => 'required|array|min:1',
            'services.*.service_id' => 'required|exists:services,id',
            'services.*.quantity' => 'required|integer|min:1',
            'subtotal' => 'required|numeric|min:0',
            'gst' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'booked_for_member_id' => 'nullable|integer' // null = booking for self
        ]);

        $user = $request->user();

        // Verify address belongs to user
        $address = $user->addresses()->find($validated['address_id']);
        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found or does not belong to user'
            ], 404);
        }

        // Resolve booked_for member
        $bookedForMember = $this->resolveBookedForMember($user, $validated['booked_for_member_id'] ?? null);
        if ($bookedForMember === false) {
            return response()->json(['success' => false, 'message' => 'Member not found or does not belong to you'], 404);
        }

        // Create booking
        $booking = Booking::create([
            'user_id' => $user->id,
            'address_id' => $validated['address_id'],
            'booking_type' => 'instant',
            'status' => 'pending',
            'coupon_code' => $validated['coupon_code'] ?? null,
            'subtotal' => $validated['subtotal'],
            'gst' => $validated['gst'],
            'total' => $validated['total'],
            'booked_for_member_id' => $bookedForMember ? $bookedForMember->id : null,
            'booked_for_name' => $bookedForMember ? $bookedForMember->name : null,
            'booked_for_phone' => $bookedForMember ? $bookedForMember->phone : null,
            'booking_details' => $validated
        ]);

        // Create booking services
        foreach ($validated['services'] as $service) {
            BookingService::create([
                'booking_id' => $booking->id,
                'service_id' => $service['service_id'],
                'quantity' => $service['quantity'],
                'service_price' => $validated['subtotal']
            ]);
        }

        // Send WhatsApp notification if booking is for someone else
        if ($bookedForMember) {
            $this->notifyBookedForMember($user, $bookedForMember, $booking);
        }

        return response()->json([
            'success' => true,
            'message' => 'Instant booking created successfully',
            'data' => $this->formatBooking($booking)
        ], 201);
    }

    public function scheduled(Request $request)
    {
        $validated = $request->validate([
            'address_id' => 'required|exists:addresses,id',
            'scheduled_date' => 'required|date_format:Y-m-d|after:today',
            'time_slot' => 'required|string|max:20',
            'coupon_code' => 'nullable|string|max:50',
            'services' => 'required|array|min:1',
            'services.*.service_id' => 'required|exists:services,id',
            'services.*.quantity' => 'required|integer|min:1',
            'subtotal' => 'required|numeric|min:0',
            'gst' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'booked_for_member_id' => 'nullable|integer'
        ]);

        $user = $request->user();

        // Verify address belongs to user
        $address = $user->addresses()->find($validated['address_id']);
        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found or does not belong to user'
            ], 404);
        }

        // Resolve booked_for member
        $bookedForMember = $this->resolveBookedForMember($user, $validated['booked_for_member_id'] ?? null);
        if ($bookedForMember === false) {
            return response()->json(['success' => false, 'message' => 'Member not found or does not belong to you'], 404);
        }

        // Create booking
        $booking = Booking::create([
            'user_id' => $user->id,
            'address_id' => $validated['address_id'],
            'booking_type' => 'scheduled',
            'status' => 'pending',
            'coupon_code' => $validated['coupon_code'] ?? null,
            'subtotal' => $validated['subtotal'],
            'gst' => $validated['gst'],
            'total' => $validated['total'],
            'scheduled_date' => $validated['scheduled_date'],
            'time_slot' => $validated['time_slot'],
            'booked_for_member_id' => $bookedForMember ? $bookedForMember->id : null,
            'booked_for_name' => $bookedForMember ? $bookedForMember->name : null,
            'booked_for_phone' => $bookedForMember ? $bookedForMember->phone : null,
            'booking_details' => $validated
        ]);

        // Create booking services
        foreach ($validated['services'] as $service) {
            BookingService::create([
                'booking_id' => $booking->id,
                'service_id' => $service['service_id'],
                'quantity' => $service['quantity'],
                'service_price' => $validated['subtotal']
            ]);
        }

        // Send WhatsApp notification if booking is for someone else
        if ($bookedForMember) {
            $this->notifyBookedForMember($user, $bookedForMember, $booking);
        }

        return response()->json([
            'success' => true,
            'message' => 'Scheduled booking created successfully',
            'data' => $this->formatBooking($booking)
        ], 201);
    }

    public function recurring(Request $request)
    {
        $validated = $request->validate([
            'address_id' => 'required|exists:addresses,id',
            'selected_days' => 'required|array|min:1',
            'selected_days.*' => 'string|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            'time_slot' => 'required|string|max:20',
            'scheduled_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date|before_or_equal:end_date',
            'start_date' => 'required|date_format:Y-m-d|after:today',
            'end_date' => 'required|date_format:Y-m-d|after:start_date',
            'duration' => 'required|string|max:20',
            'coupon_code' => 'nullable|string|max:50',
            'services' => 'required|array|min:1',
            'services.*.service_id' => 'required|exists:services,id',
            'services.*.quantity' => 'required|integer|min:1',
            'total_visits' => 'required|integer|min:1',
            'subtotal_per_visit' => 'required|numeric|min:0',
            'gst_per_visit' => 'required|numeric|min:0',
            'total_per_visit' => 'required|numeric|min:0',
            'grand_total' => 'required|numeric|min:0',
            'booked_for_member_id' => 'nullable|integer'
        ]);

        $user = $request->user();

        // Verify address belongs to user
        $address = $user->addresses()->find($validated['address_id']);
        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found or does not belong to user'
            ], 404);
        }

        // Resolve booked_for member
        $bookedForMember = $this->resolveBookedForMember($user, $validated['booked_for_member_id'] ?? null);
        if ($bookedForMember === false) {
            return response()->json(['success' => false, 'message' => 'Member not found or does not belong to you'], 404);
        }

        // Create booking
        $booking = Booking::create([
            'user_id' => $user->id,
            'address_id' => $validated['address_id'],
            'booking_type' => 'recurring',
            'status' => 'pending',
            'coupon_code' => $validated['coupon_code'] ?? null,
            'subtotal' => $validated['subtotal_per_visit'],
            'gst' => $validated['gst_per_visit'],
            'total' => $validated['total_per_visit'],
            'scheduled_date' => $validated['scheduled_date'] ?? null,
            'selected_days' => $validated['selected_days'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'time_slot' => $validated['time_slot'],
            'duration' => $validated['duration'],
            'total_visits' => $validated['total_visits'],
            'subtotal_per_visit' => $validated['subtotal_per_visit'],
            'gst_per_visit' => $validated['gst_per_visit'],
            'total_per_visit' => $validated['total_per_visit'],
            'grand_total' => $validated['grand_total'],
            'booked_for_member_id' => $bookedForMember ? $bookedForMember->id : null,
            'booked_for_name' => $bookedForMember ? $bookedForMember->name : null,
            'booked_for_phone' => $bookedForMember ? $bookedForMember->phone : null,
            'booking_details' => $validated
        ]);

        // Create booking services
        foreach ($validated['services'] as $service) {
            BookingService::create([
                'booking_id' => $booking->id,
                'service_id' => $service['service_id'],
                'quantity' => $service['quantity'],
                'service_price' => $validated['subtotal_per_visit']
            ]);
        }

        // Send WhatsApp notification if booking is for someone else
        if ($bookedForMember) {
            $this->notifyBookedForMember($user, $bookedForMember, $booking);
        }

        return response()->json([
            'success' => true,
            'message' => 'Recurring booking created successfully',
            'data' => $this->formatBooking($booking)
        ], 201);
    }

    public function updateRecurring(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->where('booking_type', 'recurring')
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Recurring booking not found'
            ], 404);
        }

        $validated = $request->validate([
            'address_id' => 'nullable|exists:addresses,id',
            'selected_days' => 'nullable|array|min:1',
            'selected_days.*' => 'string|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            'time_slot' => 'nullable|string|max:20',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d',
            'duration' => 'nullable|string|max:20',
            'coupon_code' => 'nullable|string|max:50',
            'services' => 'nullable|array|min:1',
            'services.*.service_id' => 'required|exists:services,id',
            'services.*.quantity' => 'required|integer|min:1',
            'total_visits' => 'nullable|integer|min:1',
            'subtotal_per_visit' => 'nullable|numeric|min:0',
            'gst_per_visit' => 'nullable|numeric|min:0',
            'total_per_visit' => 'nullable|numeric|min:0',
            'grand_total' => 'nullable|numeric|min:0'
        ]);

        // Update booking with provided fields
        $booking->update(array_filter($validated, function ($value) {
            return $value !== null;
        }));

        // Update services if provided
        if (isset($validated['services'])) {
            $booking->services()->delete();
            foreach ($validated['services'] as $service) {
                BookingService::create([
                    'booking_id' => $booking->id,
                    'service_id' => $service['service_id'],
                    'quantity' => $service['quantity'],
                    'service_price' => $validated['subtotal_per_visit'] ?? $booking->subtotal_per_visit
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Recurring booking updated successfully',
            'data' => $this->formatBooking($booking->refresh())
        ], 200);
    }

    /**
     * Get single booking details
     * 
     * Used for viewing booking in cart/confirmation screen
     */
    public function show(Request $request, $booking_id)
    {
        try {
            $user = $request->user();

            $booking = Booking::where('id', $booking_id)
                ->where('user_id', $user->id)
                ->first();

            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking not found'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $this->formatBookingWithDetails($booking)
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get booking error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving booking'
            ], 500);
        }
    }

    public function index(Request $request)
    {
        $request->validate([
            // booking_type filter: all (default), instant, scheduled, recurring
            'booking_type' => 'nullable|in:all,instant,scheduled,recurring',
            // status_group filter: all (default), ongoing, completed, cancelled
            'status_group'  => 'nullable|in:all,ongoing,completed,cancelled',
            'page'          => 'nullable|integer|min:1',
            'limit'         => 'nullable|integer|min:1|max:50',
        ]);

        $user = $request->user();
        $limit = $request->input('limit', 10);

        $query = Booking::where('user_id', $user->id)
            ->with(['services.service', 'partner', 'address'])
            ->orderBy('created_at', 'desc');

        // Filter by booking type (tab: All / Instant / Schedule / Recurring)
        $type = $request->input('booking_type', 'all');
        if ($type !== 'all') {
            $query->where('booking_type', $type);
        }

        // Filter by status group
        $statusGroup = $request->input('status_group', 'all');
        if ($statusGroup === 'ongoing') {
            $query->whereIn('status', ['pending', 'finding', 'accepted', 'in_progress']);
        } elseif ($statusGroup === 'completed') {
            $query->where('status', 'completed');
        } elseif ($statusGroup === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        $bookings = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => collect($bookings->items())->map(fn($b) => $this->formatBookingForList($b))->values(),
            'pagination' => [
                'total'        => $bookings->total(),
                'per_page'     => $bookings->perPage(),
                'current_page' => $bookings->currentPage(),
                'last_page'    => $bookings->lastPage(),
            ],
        ]);
    }

    public function destroy(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$booking) {
            return response()->json([
                'success' => false,
                'message' => 'Booking not found'
            ], 404);
        }

        $booking->update(['status' => 'cancelled']);

        return response()->json([
            'success' => true,
            'message' => 'Booking cancelled successfully'
        ], 200);
    }

    /**
     * POST /api/bookings/{id}/rate
     * Rate the partner after a completed booking.
     * Body: { "rating": 4, "review": "Great service!" }
     */
    /**
     * GET /api/bookings/{id}/rate-info
     * Returns the data needed to render the "Rate your service" popup:
     *   - service date, time slot, address, partner info
     *   - whether already rated
     * Frontend calls this when user taps the "Rate" button.
     */
    public function rateInfo(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->with(['partner', 'address', 'services.service'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($booking->status !== 'completed') {
            return response()->json(['success' => false, 'message' => 'Rating is only available for completed bookings'], 400);
        }

        // Build display date/time string matching Figma ("Today at 7:30 PM")
        $scheduledDate = $booking->scheduled_date ?? $booking->start_date ?? $booking->created_at->toDateString();
        $isToday = \Carbon\Carbon::parse($scheduledDate)->isToday();
        $dateLabel = $isToday ? 'Today' : \Carbon\Carbon::parse($scheduledDate)->format('j M');
        $timeLabel = $booking->time_slot ?? ($booking->service_started_at?->format('g:i A'));
        $displayDateTime = $timeLabel ? "{$dateLabel} at {$timeLabel}" : $dateLabel;

        // Address display
        $address = $booking->address;
        $addressDisplay = $address
            ? implode(', ', array_filter([
                $address->address_line1 ?? $address->address ?? null,
                $address->city ?? null,
            ]))
            : null;

        return response()->json([
            'success' => true,
            'data' => [
                'booking_id'      => $booking->id,
                'is_rated'        => !is_null($booking->partner_rating),
                'existing_rating' => $booking->partner_rating,  // null if not yet rated
                'existing_review' => $booking->partner_review,
                'display_datetime' => $displayDateTime,         // "Today at 7:30 PM"
                'address'          => $addressDisplay,          // "201, Ganpati, Pocket 25..."
                'partner' => $booking->partner ? [
                    'id'         => $booking->partner->id,
                    'name'       => $booking->partner->name,
                    'photo_url'  => $booking->partner->photo_url,
                    'image_url'  => $booking->partner->photo_url,
                    'image'      => $booking->partner->photo_url,
                    'rating'     => $booking->partner->rating,
                    'experience' => $booking->partner->experience,
                ] : null,
                'services' => $booking->services->map(fn($s) => $s->service?->name)->filter()->values(),
            ],
        ]);
    }

    /**
     * POST /api/bookings/{id}/rate
     * Submit star rating after viewing the "Rate your service" popup.
     * Body: { "rating": 4, "review": "Optional text review" }
     * review is optional — the Figma popup only shows stars, no text field.
     */
    public function rate(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->with(['partner', 'address'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        if ($booking->status !== 'completed') {
            return response()->json(['success' => false, 'message' => 'You can only rate completed bookings'], 400);
        }

        if ($booking->partner_rating) {
            return response()->json(['success' => false, 'message' => 'You have already rated this booking'], 400);
        }

        $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:500',
        ]);

        $booking->update([
            'partner_rating' => $request->rating,
            'partner_review' => $request->review,
            'rated_at'       => now(),
        ]);

        // Recalculate partner's average rating across all rated completed bookings
        if ($booking->partner_id) {
            $partner = $booking->partner;
            if ($partner) {
                $avgRating = Booking::where('partner_id', $partner->id)
                    ->where('status', 'completed')
                    ->whereNotNull('partner_rating')
                    ->avg('partner_rating');

                $reviewsCount = Booking::where('partner_id', $partner->id)
                    ->whereNotNull('partner_rating')
                    ->count();

                $partner->update([
                    'rating'        => round($avgRating, 2),
                    'reviews_count' => $reviewsCount,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your rating!',
            'data' => [
                'booking_id'     => $booking->id,
                'rating_given'   => $booking->partner_rating,
                'review_given'   => $booking->partner_review,
                'rated_at'       => now()->toDateTimeString(),
                'partner' => $booking->partner ? [
                    'id'          => $booking->partner->id,
                    'name'        => $booking->partner->name,
                    'new_avg_rating' => $booking->partner->fresh()->rating,
                ] : null,
            ],
        ]);
    }

    /**
     * GET /api/bookings/{id}/book-again
     * Returns pre-filled booking details from a past booking so the frontend
     * can let the user re-create the same booking with one tap.
     */
    public function bookAgain(Request $request, $booking_id)
    {
        $user = $request->user();

        $booking = Booking::where('id', $booking_id)
            ->where('user_id', $user->id)
            ->with(['services.service', 'address'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pre-filled booking details for re-booking',
            'data' => [
                'booking_type' => $booking->booking_type,
                'address_id'   => $booking->address_id,
                'address'      => $booking->address ? [
                    'id'           => $booking->address->id,
                    'full_address' => $booking->address->address_line1 . ', ' . $booking->address->city,
                ] : null,
                'services' => $booking->services->map(fn($s) => [
                    'service_id' => $s->service_id,
                    'name'       => $s->service?->name,
                    'quantity'   => $s->quantity,
                    'price'      => $s->service?->price,
                ]),
                'duration'       => $booking->duration,
                'selected_days'  => $booking->selected_days,
                'time_slot'      => $booking->time_slot,
                'subtotal'       => $booking->subtotal,
                'gst'            => $booking->gst,
                'total'          => $booking->total,
            ],
        ]);
    }

    /**
     * Resolve the member being booked for.
     * Returns null if booking is for self, member object if for someone else, false if member not found.
     */
    private function resolveBookedForMember($user, $memberId)
    {
        if (!$memberId) {
            return null; // Booking for self
        }

        $member = UserMember::where('id', $memberId)->where('user_id', $user->id)->first();
        return $member ?: false; // false = not found / unauthorized
    }

    /**
     * Send WhatsApp notification to the person the booking was made for.
     */
    private function notifyBookedForMember($user, $member, $booking): void
    {
        try {
            $bookingData = [
                'booking_type' => $booking->booking_type,
                'scheduled_date' => $booking->scheduled_date,
                'start_date' => $booking->start_date,
                'time_slot' => $booking->time_slot,
                'services' => $booking->services->map(fn($s) => [
                    'service_name' => $s->service->name ?? 'Service'
                ])->toArray()
            ];

            $whatsApp = new WhatsAppService();
            $sent = $whatsApp->sendBookingNotification(
                toPhone: $member->phone,
                toName: $member->name,
                bookedByName: $user->name ?? 'Someone',
                booking: $bookingData
            );

            if ($sent) {
                $booking->update(['whatsapp_notified' => true]);
            }
        } catch (\Exception $e) {
            Log::error('WhatsApp notification failed: ' . $e->getMessage());
        }
    }

    private function formatBooking($booking)
    {
        return [
            'id' => $booking->id,
            'user_id' => $booking->user_id,
            'address_id' => $booking->address_id,
            'booking_type' => $booking->booking_type,
            'status' => $booking->status,
            'booked_for' => $booking->booked_for_member_id ? [
                'member_id' => $booking->booked_for_member_id,
                'name' => $booking->booked_for_name,
                'phone' => $booking->booked_for_phone,
                'whatsapp_notified' => $booking->whatsapp_notified
            ] : null,
            'coupon_code' => $booking->coupon_code,
            'subtotal' => $booking->subtotal,
            'gst' => $booking->gst,
            'total' => $booking->total,
            'scheduled_date' => $booking->scheduled_date,
            'time_slot' => $booking->time_slot,
            'selected_days' => $booking->selected_days,
            'start_date' => $booking->start_date,
            'end_date' => $booking->end_date,
            'duration' => $booking->duration,
            'total_visits' => $booking->total_visits,
            'subtotal_per_visit' => $booking->subtotal_per_visit,
            'gst_per_visit' => $booking->gst_per_visit,
            'total_per_visit' => $booking->total_per_visit,
            'grand_total' => $booking->grand_total,
            'services' => $booking->services->map(fn($s) => [
                'id' => $s->id,
                'service_id' => $s->service_id,
                'quantity' => $s->quantity,
                'service_price' => $s->service_price
            ])->toArray(),
            'created_at' => $booking->created_at,
            'updated_at' => $booking->updated_at
        ];
    }

    /**
     * Format a booking as a list card — matches the Figma "Your Bookings" screen.
     * Includes partner info, status label, service summary, and which action buttons to show.
     */
    private function formatBookingForList($booking): array
    {
        // Map DB status → display label
        $statusLabel = match($booking->status) {
            'pending', 'finding', 'accepted', 'in_progress' => 'Ongoing',
            'completed'  => 'Completed',
            'cancelled'  => 'Cancelled',
            default      => ucfirst($booking->status),
        };

        // Action buttons visible on the card
        $actions = match($booking->status) {
            'pending', 'finding', 'accepted', 'in_progress' => ['cancel', 'track_partner'],
            'completed' => $booking->partner_rating ? ['book_again'] : ['rate', 'book_again'],
            'cancelled' => ['book_again'],
            default     => [],
        };

        // Display date: prefer scheduled_date / start_date for recurring, else created_at
        $displayDate = $booking->scheduled_date
            ?? $booking->start_date
            ?? $booking->created_at->toDateString();

        // Service name summary (first service name + count if more)
        $firstService = $booking->services->first();
        $serviceName  = $firstService?->service?->name ?? 'Service';
        $extraCount   = $booking->services->count() - 1;
        $serviceLabel = $extraCount > 0 ? "{$serviceName} +{$extraCount} more" : $serviceName;

        // Partner info (null if not yet assigned)
        $partner = $booking->partner;
        $startPin = in_array($booking->status, ['accepted', 'in_progress']) ? $booking->start_pin : null;

        return [
            'id'            => $booking->id,
            'booking_type'  => $booking->booking_type,   // instant | scheduled | recurring
            'status'        => $booking->status,
            'status_label'  => $statusLabel,             // Ongoing | Completed | Cancelled
            'start_pin'     => $startPin,
            'work_otp'      => $startPin,
            'is_rated'      => !is_null($booking->partner_rating),
            'partner'       => $partner ? [
                'id'        => $partner->id,
                'name'      => $partner->name,
                'photo_url' => $partner->photo_url,
                'image_url' => $partner->photo_url,
                'image'     => $partner->photo_url,
                'rating'    => $partner->rating,
                'experience' => $partner->experience,
                'total_jobs' => $partner->total_jobs,
            ] : null,
            'service_label' => $serviceLabel,
            'display_date'  => $displayDate,
            'time_slot'     => $booking->time_slot,
            'total'         => $booking->total,
            'payment_status' => $booking->payment_status ?? 'pending',
            'actions'       => $actions,   // what buttons to show on the card
            'created_at'    => $booking->created_at->toDateTimeString(),
        ];
    }

    /**
     * Format booking with full service details
     * Used for cart/confirmation display with service names, prices, etc.
     */
    private function formatBookingWithDetails($booking)
    {
        $address = $booking->address;
        $services = $booking->services->map(function($bookingService) {
            $service = $bookingService->service;
            return [
                'booking_service_id' => $bookingService->id,
                'service_id' => $bookingService->service_id,
                'name' => $service->name ?? 'Service',
                'quantity' => $bookingService->quantity,
                'price' => $service->price ?? $bookingService->service_price,
                'service_price' => $bookingService->service_price,
                'total_price' => $bookingService->quantity * ($service->price ?? $bookingService->service_price)
            ];
        })->toArray();

        $formattedResponse = [
            'id' => $booking->id,
            'booking_type' => $booking->booking_type,
            'status' => $booking->status,
            'services' => $services,
            'address' => [
                'id' => $address->id ?? null,
                'label' => $address->label ?? null,
                'full_address' => $address->address ?? null,
                'apartment' => $address->apartment ?? null,
                'building_name' => $address->building_name ?? null,
                'area' => $address->area ?? null,
                'city' => $address->city ?? null,
                'state' => $address->state ?? null,
                'postal_code' => $address->postal_code ?? null,
                'latitude' => $address->latitude ?? null,
                'longitude' => $address->longitude ?? null
            ],
            'bill_details' => [
                'subtotal' => $booking->subtotal ?? $booking->subtotal_per_visit,
                'gst' => $booking->gst ?? $booking->gst_per_visit,
                'total' => $booking->total ?? $booking->total_per_visit
            ],
            'coupon' => $booking->coupon_code ? [
                'code' => $booking->coupon_code,
                'discount' => 0 // Can be enhanced with discount calculation
            ] : null
        ];

        // Add booking-type specific fields
        if ($booking->booking_type === 'instant') {
            $formattedResponse['booking_details'] = [
                'type' => 'instant',
                'booked_at' => $booking->created_at
            ];
        } elseif ($booking->booking_type === 'scheduled') {
            $formattedResponse['booking_details'] = [
                'type' => 'scheduled',
                'scheduled_date' => $booking->scheduled_date,
                'time_slot' => $booking->time_slot
            ];
        } elseif ($booking->booking_type === 'recurring') {
            // Calculate frequency display
            $frequency = 'Custom';
            $selectedDays = $booking->selected_days ?? [];
            if (count($selectedDays) === 7) {
                $frequency = 'Everyday';
            } elseif (count($selectedDays) === 5 && !in_array('Saturday', $selectedDays) && !in_array('Sunday', $selectedDays)) {
                $frequency = 'Weekdays';
            } elseif (count($selectedDays) === 2 && in_array('Saturday', $selectedDays) && in_array('Sunday', $selectedDays)) {
                $frequency = 'Weekends';
            }

            $formattedResponse['booking_details'] = [
                'type' => 'recurring',
                'frequency' => $frequency,
                'selected_days' => $selectedDays,
                'start_date' => $booking->start_date,
                'end_date' => $booking->end_date,
                'start_time' => $booking->time_slot,
                'duration' => $booking->duration,
                'total_visits' => $booking->total_visits,
                'subtotal_per_visit' => $booking->subtotal_per_visit,
                'gst_per_visit' => $booking->gst_per_visit,
                'total_per_visit' => $booking->total_per_visit,
                'grand_total' => $booking->grand_total
            ];
        }

        return $formattedResponse;
    }
}
