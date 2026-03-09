<?php

namespace App\Http\Controllers\Booking;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Models\Booking;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SlotsController extends Controller
{
    /**
     * Get available time slots for a specific date
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function available(Request $request)
    {
        try {
            $validated = $request->validate([
                'date' => 'required|date_format:Y-m-d|after:today',
                'service_ids' => 'nullable|array',
                'service_ids.*' => 'integer',
                'duration' => 'nullable|string|max:20'
            ]);

            $date = $validated['date'];
            $serviceIds = $validated['service_ids'] ?? [];
            $duration = $validated['duration'] ?? '1 hr';

            // Define available time slots
            $allSlots = [
                '2:30 PM',
                '3:00 PM',
                '3:30 PM',
                '4:00 PM',
                '4:30 PM',
                '5:00 PM',
                '5:30 PM',
                '6:00 PM',
                '6:30 PM',
                '7:00 PM',
                '7:30 PM',
                '8:00 PM'
            ];

            // Get booked slots for this date
            $bookedSlots = Booking::where('scheduled_date', $date)
                ->whereIn('status', ['confirmed', 'pending'])
                ->pluck('time_slot')
                ->toArray();

            // Also check recurring bookings that fall on this date
            $dateCarbon = Carbon::parse($date);
            $dayName = $dateCarbon->format('l'); // e.g., "Monday"

            $recurringBookings = Booking::where('booking_type', 'recurring')
                ->whereIn('status', ['confirmed', 'pending'])
                ->where('start_date', '<=', $date)
                ->where('end_date', '>=', $date)
                ->get();

            foreach ($recurringBookings as $booking) {
                $selectedDays = $booking->selected_days ?? [];
                if (in_array($dayName, $selectedDays)) {
                    $bookedSlots[] = $booking->time_slot;
                }
            }

            $bookedSlots = array_unique($bookedSlots);

            // Calculate available slots
            $availableSlots = array_map(function($slot) use ($bookedSlots) {
                return [
                    'time' => $slot,
                    'available' => !in_array($slot, $bookedSlots),
                    'status' => in_array($slot, $bookedSlots) ? 'booked' : 'available'
                ];
            }, $allSlots);

            return response()->json([
                'success' => true,
                'data' => [
                    'date' => $date,
                    'day' => $dayName,
                    'duration' => $duration,
                    'available_slots' => $availableSlots,
                    'booked_count' => count(array_filter($availableSlots, fn($s) => !$s['available'])),
                    'available_count' => count(array_filter($availableSlots, fn($s) => $s['available']))
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Get available slots error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving available slots'
            ], 500);
        }
    }

    /**
     * Get available dates for next N days
     * Useful for recurring booking frequency selection
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function availableDates(Request $request)
    {
        try {
            $validated = $request->validate([
                'days_ahead' => 'nullable|integer|min:1|max:90'
            ]);

            $daysAhead = $validated['days_ahead'] ?? 30;
            $availableDates = [];

            $startDate = Carbon::tomorrow();
            for ($i = 0; $i < $daysAhead; $i++) {
                $date = $startDate->copy()->addDays($i);
                $dayName = $date->format('l');
                
                // Check if date has available slots
                $bookedCount = Booking::where('scheduled_date', $date->format('Y-m-d'))
                    ->whereIn('status', ['confirmed', 'pending'])
                    ->count();

                $availableDates[] = [
                    'date' => $date->format('Y-m-d'),
                    'day' => $dayName,
                    'display_date' => $date->format('d M'),
                    'has_availability' => $bookedCount < 12 // 12 slots per day
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => "{$daysAhead} days from tomorrow",
                    'available_dates' => $availableDates
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get available dates error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving available dates'
            ], 500);
        }
    }
}
