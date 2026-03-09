<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    /**
     * Send WhatsApp notification when a booking is made for someone else.
     *
     * @param string $toPhone  - Recipient's phone number (e.g., "919876543210")
     * @param string $toName   - Recipient's name
     * @param string $bookedByName - The user who made the booking
     * @param array  $booking  - Booking details
     * @return bool
     */
    public function sendBookingNotification(string $toPhone, string $toName, string $bookedByName, array $booking): bool
    {
        $message = $this->buildBookingMessage($toName, $bookedByName, $booking);

        $provider = config('services.whatsapp.provider', 'twilio');

        if ($provider === 'twilio') {
            return $this->sendViaTwilio($toPhone, $message);
        }

        if ($provider === 'meta') {
            return $this->sendViaMeta($toPhone, $message);
        }

        // Log-only mode for development (no real WhatsApp API configured)
        Log::info('WhatsApp notification (log-only mode)', [
            'to' => $toPhone,
            'name' => $toName,
            'message' => $message
        ]);
        return true;
    }

    /**
     * Build the WhatsApp message text
     */
    private function buildBookingMessage(string $toName, string $bookedByName, array $booking): string
    {
        $servicesList = collect($booking['services'] ?? [])->pluck('service_name')->implode(', ');
        $bookingType = ucfirst($booking['booking_type'] ?? 'instant');
        $date = $booking['scheduled_date'] ?? ($booking['start_date'] ?? 'Today');
        $timeSlot = $booking['time_slot'] ?? '';

        $message  = "Hello {$toName}! 👋\n\n";
        $message .= "✅ *{$bookedByName}* has booked a *maid service* for you on *Pronto*.\n\n";
        $message .= "📋 *Booking Details:*\n";
        $message .= "• Services: {$servicesList}\n";
        $message .= "• Type: {$bookingType}\n";

        if ($date !== 'Today') {
            $message .= "• Date: {$date}\n";
        }
        if ($timeSlot) {
            $message .= "• Time: {$timeSlot}\n";
        }

        $message .= "\n🏠 The maid will arrive at your location.\n";
        $message .= "📲 Download Pronto app to track your booking.\n\n";
        $message .= "Thank you for using Pronto! 🙏";

        return $message;
    }

    /**
     * Send via Twilio WhatsApp API
     * Requires: TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, TWILIO_WHATSAPP_FROM in .env
     */
    private function sendViaTwilio(string $toPhone, string $message): bool
    {
        $accountSid = config('services.twilio.account_sid');
        $authToken  = config('services.twilio.auth_token');
        $from       = config('services.twilio.whatsapp_from'); // e.g. "whatsapp:+14155238886"

        $toPhone = 'whatsapp:+' . ltrim($toPhone, '+');

        try {
            $response = Http::withBasicAuth($accountSid, $authToken)
                ->asForm()
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$accountSid}/Messages.json", [
                    'From' => $from,
                    'To'   => $toPhone,
                    'Body' => $message
                ]);

            if ($response->successful()) {
                Log::info('WhatsApp sent via Twilio', ['to' => $toPhone]);
                return true;
            }

            Log::error('Twilio WhatsApp failed', ['response' => $response->body()]);
            return false;
        } catch (\Exception $e) {
            Log::error('Twilio WhatsApp exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Send via Meta (Facebook) WhatsApp Cloud API
     * Requires: META_WHATSAPP_TOKEN, META_WHATSAPP_PHONE_ID in .env
     */
    private function sendViaMeta(string $toPhone, string $message): bool
    {
        $token   = config('services.meta.whatsapp_token');
        $phoneId = config('services.meta.whatsapp_phone_id');
        $toPhone = ltrim($toPhone, '+');

        try {
            $response = Http::withToken($token)
                ->post("https://graph.facebook.com/v18.0/{$phoneId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to'                => $toPhone,
                    'type'              => 'text',
                    'text'              => ['body' => $message]
                ]);

            if ($response->successful()) {
                Log::info('WhatsApp sent via Meta', ['to' => $toPhone]);
                return true;
            }

            Log::error('Meta WhatsApp failed', ['response' => $response->body()]);
            return false;
        } catch (\Exception $e) {
            Log::error('Meta WhatsApp exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
