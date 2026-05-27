<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Partner;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerBookingController extends Controller
{
    /**
     * GET /api/partner/bookings/nearby
     * Returns all unassigned bookings (partner location is ignored).
     */
    public function nearbyJobs(Request $request)
    {
        // Show all bookings without partner assigned (any status)
        $jobs = Booking::with(['user', 'address', 'services.service'])
            ->whereNull('bookings.partner_id')
            ->orderByDesc('bookings.created_at')
            ->get();

        return response()->json([
            'success' => true,
            'count' => $jobs->count(),
            'data' => $jobs->map(function ($job) {
                return [
                    'booking_id' => $job->id,
                    'booking_type' => $job->booking_type,
                    'status' => $job->status,
                    'customer_id' => $job->user?->id,
                    'customer_name' => $job->user?->name ?? 'Customer',
                    'customer_phone' => $job->user?->phone,
                    'customer_photo' => $job->user?->photo_url,
                    'address' => $job->address?->address_line1 . ', ' . $job->address?->city,
                    'scheduled_date' => $job->scheduled_date?->format('d M Y') ?? $job->created_at->format('d M Y'),
                    'start_date'     => $job->start_date?->format('d M Y'),
                    'end_date'       => $job->end_date?->format('d M Y'),
                    'selected_days'  => $job->selected_days ?? [],
                    'time_slot'      => $job->time_slot ?? null,
                    'services' => $job->services->map(fn($s) => [
                        'name' => $s->service?->name ?? 'Service',
                        'quantity' => $s->quantity,
                    ]),
                    'total' => $job->total,
                    'distance_km' => null,
                    'eta_minutes' => null,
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
            ->where(function ($query) use ($partner) {
                // Block partners who already rejected this booking
                $query->whereNull('rejected_by_partners')
                    ->orWhereRaw("NOT JSON_CONTAINS(rejected_by_partners, ?)", [json_encode($partner->id)]);
            })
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
                'customer_id' => $booking->user?->id,
                'customer_name' => $booking->user?->name,
                'customer_phone' => $booking->user?->phone,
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
            ->where(function ($query) use ($partner) {
                $query
                    // Case 1: finding — unassigned (partner saw it in nearby list)
                    ->where(function ($subQuery) {
                        $subQuery->where('status', 'finding')
                            ->whereNull('partner_id');
                    })
                    // Case 2: pending — unassigned (same as finding, accept also allows this)
                    ->orWhere(function ($subQuery) {
                        $subQuery->where('status', 'pending')
                            ->whereNull('partner_id');
                    })
                    // Case 3: pending — directly assigned to this partner by admin/system
                    ->orWhere(function ($subQuery) use ($partner) {
                        $subQuery->where('status', 'pending')
                            ->where('partner_id', $partner->id);
                    })
                    // Case 4: accepted — this partner already accepted it
                    ->orWhere(function ($subQuery) use ($partner) {
                        $subQuery->where('status', 'accepted')
                            ->where('partner_id', $partner->id);
                    });
            })
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        // Case 1 & 2: Rejecting an unassigned booking (finding or pending, partner_id is null)
        // Action: record rejection, booking stays in current status for other partners
        if (in_array($booking->status, ['finding', 'pending']) && $booking->partner_id === null) {
            $rejectedPartners = $booking->rejected_by_partners ?? [];
            if (!in_array($partner->id, $rejectedPartners)) {
                $rejectedPartners[] = $partner->id;
                $booking->update(['rejected_by_partners' => $rejectedPartners]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Booking rejected',
                'data' => [
                    'booking_id' => $booking->id,
                    'status' => $booking->status,
                ],
            ]);
        }

        // Case 3 & 4: Rejecting an assigned booking (pending or accepted, assigned to this partner)
        // Action: clear assignment, reset to "finding", record rejection, free partner
        if (
            ($booking->status === 'pending'  && (int) $booking->partner_id === (int) $partner->id) ||
            ($booking->status === 'accepted' && (int) $booking->partner_id === (int) $partner->id)
        ) {
            $rejectedPartners = $booking->rejected_by_partners ?? [];
            if (!in_array($partner->id, $rejectedPartners)) {
                $rejectedPartners[] = $partner->id;
            }

            $booking->update([
                'partner_id'          => null,
                'status'              => 'finding',
                'start_pin'           => null,
                'partner_assigned_at' => null,
                'rejected_by_partners' => $rejectedPartners,
            ]);

            $partner->update(['is_available' => true]);

            return response()->json([
                'success' => true,
                'message' => 'Booking rejected and returned to available jobs',
                'data' => [
                    'booking_id' => $booking->id,
                    'status'     => 'finding',
                ],
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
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
                'customer_id' => $booking->user?->id,
                'customer_name' => $booking->user?->name,
                'customer_phone' => $booking->user?->phone,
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

        // Skip update if location is locked (for testing purposes)
        if ($partner->lock_location) {
            return response()->json([
                'success' => true,
                'message' => 'Location locked (testing mode)',
                'data' => [
                    'latitude' => $partner->current_latitude,
                    'longitude' => $partner->current_longitude,
                    'updated_at' => $partner->location_updated_at,
                    'locked' => true
                ]
            ]);
        }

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
     * GET /api/partner/bookings/{booking_id}
     * Job Details page (Image 2 / Ongoing detail / Completed detail).
     * Works for:
     *   - Unassigned bookings (finding/pending) — partner views before accepting
     *   - Their own assigned bookings in any state
     */
    public function show(Request $request, $booking_id)
    {
        $partner = $request->partner();

        // Allow: booking assigned to this partner OR unassigned (finding/pending)
        $booking = Booking::with(['user', 'address', 'services.service'])
            ->where('id', $booking_id)
            ->where(function ($q) use ($partner) {
                $q->where('partner_id', $partner->id)
                  ->orWhereIn('status', ['finding', 'pending'])
                  ->orWhereNull('partner_id');
            })
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking not found'], 404);
        }

        // Service label — combine service names for display e.g. "Cooking + Cleaning"
        $serviceLabel = $booking->services
            ->map(fn($s) => $s->service?->name ?? 'Service')
            ->implode(' + ');

        // Address display
        $addr = $booking->address;
        $fullAddress = $addr
            ? trim(implode(', ', array_filter([
                $addr->address_line1,
                $addr->address_line2 ?? null,
                $addr->city,
                $addr->state ?? null,
            ])))
            : 'Not specified';

        // Build base response
        $data = [
            'booking_id'   => $booking->id,
            'status'       => $booking->status,
            'booking_type' => $booking->booking_type,
            // Price shown as header (Image 2: ₹450 at top)
            'total'        => $booking->total,

            'customer' => [
                'id'        => $booking->user?->id,
                'name'      => $booking->user?->name,
                'phone'     => $booking->user?->phone,
                'photo_url' => $booking->user?->photo_url,
            ],

            'work_location' => [
                'full_address' => $fullAddress,
                'latitude'     => $addr?->latitude,
                'longitude'    => $addr?->longitude,
            ],

            'service_type'   => $serviceLabel,
            'services'       => $booking->services->map(fn($s) => [
                'name'     => $s->service?->name ?? 'Service',
                'quantity' => $s->quantity,
                'price'    => $s->price,
            ]),

            'scheduled_date' => $booking->scheduled_date?->format('d M Y') ?? $booking->created_at->format('d M Y'),
            'start_date'     => $booking->start_date?->format('d M Y'),
            'end_date'       => $booking->end_date?->format('d M Y'),
            'selected_days'  => $booking->selected_days ?? [],
            'date'           => $booking->scheduled_date?->format('d M Y') ?? $booking->created_at->format('d M Y'),
            'time_slot'      => $booking->time_slot ?? null,

            'partner_assigned_at'  => $booking->partner_assigned_at?->toDateTimeString(),
            'service_started_at'   => $booking->service_started_at?->toDateTimeString(),
            'service_completed_at' => $booking->service_completed_at?->toDateTimeString(),

            // Only show PIN when partner needs to enter it (on verify-pin screen)
            'start_pin' => ($booking->status === 'accepted' && $booking->partner_id === $partner->id)
                ? $booking->start_pin
                : null,
        ];

        // --- Ongoing extras (Image 4 ongoing detail) ---
        if ($booking->status === 'in_progress' && $booking->service_started_at) {
            $elapsedMin   = (int) $booking->service_started_at->diffInMinutes(now());
            $durationMin  = $this->parseDurationMinutes($booking->time_slot);
            $remainingMin = max(0, $durationMin - $elapsedMin);

            $data['ongoing'] = [
                'started_at'      => $booking->service_started_at->format('h:i A'),
                'elapsed_minutes' => $elapsedMin,
                'elapsed_label'   => $this->formatDurationLabel($elapsedMin),
                'remaining_minutes' => $remainingMin,
                'remaining_label'   => $remainingMin > 0
                    ? 'Ongoing - ' . $this->formatDurationLabel($remainingMin) . ' remaining'
                    : 'Wrapping up',
                'progress_percent' => $durationMin > 0
                    ? min(100, round(($elapsedMin / $durationMin) * 100))
                    : 0,
            ];
        }

        // --- Completed extras (last Figma: client feedback + payment summary) ---
        if ($booking->status === 'completed') {
            $baseServiceFee   = $booking->subtotal;
            $convenienceTax   = $booking->gst + ($booking->platform_fee ?? 0);
            $totalEarning     = $booking->total + ($booking->tip_amount ?? 0);

            $data['client_feedback'] = [
                'rating'      => $booking->partner_rating,
                'review'      => $booking->partner_review,
                'rated_at'    => $booking->rated_at?->format('d M Y, h:i A'),
                'has_feedback' => !is_null($booking->partner_rating),
            ];

            $data['payment_summary'] = [
                'base_service_fee'  => round($baseServiceFee, 2),
                'convenience_tax'   => round($convenienceTax, 2),
                'tip_amount'        => round($booking->tip_amount ?? 0, 2),
                'total_earning'     => round($totalEarning, 2),
                'payment_method'    => $booking->payment_method,
                'payment_status'    => $booking->payment_status,
            ];
        }

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * GET /api/partner/bookings/my-jobs?tab=upcoming|ongoing|completed
     * My Jobs page — three tabs (Image 4 series).
     */
    public function myJobs(Request $request)
    {
        $partner = $request->partner();
        // Support both `tab` and legacy `status` query param (e.g. ?status=ongoing)
        $tab     = $request->query('tab', $request->query('status', 'upcoming'));

        $query = Booking::where('partner_id', $partner->id)
            ->with(['user', 'address', 'services.service'])
            ->orderBy('scheduled_date', 'asc')
            ->orderBy('created_at', 'desc');

        switch ($tab) {
            case 'ongoing':
                $query->where('status', 'in_progress');
                break;
            case 'completed':
                $query->where('status', 'completed');
                break;
                default: // upcoming
                $query->whereIn('status', ['pending', 'finding', 'accepted']);
                break;
        }

        $jobs = $query->get()->map(function ($job) use ($tab) {
            $addr         = $job->address;
            $addressShort = $addr ? ($addr->city . ', ' . ($addr->state ?? '')) : 'Location';
            $serviceLabel = $job->services
                ->map(fn($s) => $s->service?->name ?? 'Service')
                ->implode(' + ');
            $serviceTags  = $job->services->map(fn($s) => $s->service?->name ?? 'Service')->values();

            // Status badge label matching Figma
            $statusBadge = match ($job->status) {
                'in_progress' => 'Ongoing',
                'completed'   => 'Completed',
                'accepted'    => 'Confirmed',
                'pending', 'finding' => ucfirst($job->booking_type), // Instant / Scheduled
                default       => ucfirst($job->status),
            };

            $base = [
                'booking_id'    => $job->id,
                'booking_type'  => $job->booking_type,
                'status'        => $job->status,
                'status_badge'  => $statusBadge,
                'customer_id'   => $job->user?->id,
                'customer_name' => $job->user?->name ?? 'Customer',
                'customer_phone'=> $job->user?->phone,
                'customer_photo'=> $job->user?->photo_url,
                'location'      => $addressShort,
                'service_label' => $serviceLabel,
                'service_tags'  => $serviceTags,
                'total'         => $job->total,
                'duration'      => $job->duration ?? '2 hrs',
                'scheduled_date'=> $job->scheduled_date?->format('d M Y') ?? $job->created_at->format('d M Y'),
                'time_slot'     => $job->time_slot ?? null,
            ];

            // Tab-specific additions
            if ($tab === 'ongoing' && $job->service_started_at) {
                $elapsedMin  = (int) $job->service_started_at->diffInMinutes(now());
                $durationMin = $this->parseDurationMinutes($job->time_slot);
                $remaining   = max(0, $durationMin - $elapsedMin);

                $base['ongoing'] = [
                    'started_at'         => $job->service_started_at->format('h:i A'),
                    'elapsed_label'      => 'Started at ' . $job->service_started_at->format('h:i A'),
                    'remaining_label'    => $remaining > 0
                        ? 'Ongoing - ' . $this->formatDurationLabel($remaining) . ' remaining'
                        : 'Wrapping up',
                    'progress_percent'   => $durationMin > 0
                        ? min(100, round(($elapsedMin / $durationMin) * 100))
                        : 0,
                ];
            }

            if ($tab === 'completed') {
                $base['completed_at']    = $job->service_completed_at?->format('d M Y, h:i A');
                $base['partner_rating']  = $job->partner_rating;
                $base['has_feedback']    = !is_null($job->partner_rating);
                $base['total_earning']   = round(($job->total ?? 0) + ($job->tip_amount ?? 0), 2);
            }

            return $base;
        });

        return response()->json([
            'success' => true,
            'tab'     => $tab,
            'count'   => $jobs->count(),
            'data'    => $jobs,
        ]);
    }

    /**
     * GET /api/partner/bookings/{booking_id}/invoice
     * Invoice data for a completed booking (last Figma screen).
     */
    public function invoiceDownload(Request $request, $booking_id)
    {
        $partner = $request->partner();

        $booking = Booking::with(['user', 'address', 'services.service'])
            ->where('id', $booking_id)
            ->where('partner_id', $partner->id)
            ->where('status', 'completed')
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Completed booking not found'], 404);
        }

        $serviceLabel = $booking->services
            ->map(fn($s) => $s->service?->name ?? 'Service')
            ->implode(' + ');

        $addr = $booking->address;
        $fullAddress = $addr
            ? trim(implode(', ', array_filter([
                $addr->address_line1,
                $addr->address_line2 ?? null,
                $addr->city,
                $addr->state ?? null,
            ])))
            : 'Not specified';

        $baseServiceFee = round($booking->subtotal ?? 0, 2);
        $convenienceTax = round(($booking->gst ?? 0) + ($booking->platform_fee ?? 0), 2);
        $tipAmount      = round($booking->tip_amount ?? 0, 2);
        $totalEarning   = round(($booking->total ?? 0) + $tipAmount, 2);

        return response()->json([
            'success' => true,
            'data'    => [
                'invoice_number'    => 'INV-' . str_pad($booking->id, 6, '0', STR_PAD_LEFT),
                'booking_id'        => $booking->id,
                'completed_at'      => $booking->service_completed_at?->format('d M Y, h:i A'),

                'customer' => [
                    'id'        => $booking->user?->id,
                    'name'      => $booking->user?->name,
                    'phone'     => $booking->user?->phone,
                    'photo_url' => $booking->user?->photo_url,
                ],

                'service_type' => $serviceLabel,
                'timeline'     => ($booking->scheduled_date?->format('d M Y') ?? $booking->created_at->format('d M Y')) . ($booking->time_slot ? ', ' . $booking->time_slot : ''),
                'work_address' => $fullAddress,

                'client_feedback' => [
                    'rating'  => $booking->partner_rating,
                    'review'  => $booking->partner_review,
                    'rated_at'=> $booking->rated_at?->format('d M Y'),
                ],

                'payment_summary' => [
                    'base_service_fee'  => round($baseServiceFee, 2),
                    'convenience_tax'   => $convenienceTax,
                    'tip_amount'        => $tipAmount,
                    'total_earning'     => $totalEarning,
                    'payment_method'    => $booking->payment_method,
                    'payment_status'    => $booking->payment_status,
                ],
            ],
        ]);
    }

    // --- Helpers ---

    /** Parse "9:00 AM- 1:00 PM" time slot into duration in minutes */
    private function parseDurationMinutes(?string $timeSlot): int
    {
        if (!$timeSlot) return 120; // default 2 hrs
        // Try to extract two times e.g. "9:00 AM- 1:00 PM"
        if (preg_match('/(\d+:\d+\s*[AP]M)\s*-\s*(\d+:\d+\s*[AP]M)/i', $timeSlot, $m)) {
            $start = \Carbon\Carbon::createFromFormat('g:i A', trim($m[1]));
            $end   = \Carbon\Carbon::createFromFormat('g:i A', trim($m[2]));
            return max(30, (int) $start->diffInMinutes($end));
        }
        return 120;
    }

    /** Format minutes into human label e.g. "1 hr 20 min" */
    private function formatDurationLabel(int $minutes): string
    {
        if ($minutes < 60) return $minutes . ' min';
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return $m > 0 ? "{$h} hr {$m} min" : "{$h} hr";
    }
}
