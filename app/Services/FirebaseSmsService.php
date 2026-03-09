<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseSmsService implements SmsServiceInterface
{
    private $apiKey;
    private $projectId;

    public function __construct()
    {
        $this->apiKey = config('firebase.api_key');
        $this->projectId = config('firebase.project_id');
    }

    /**
     * Send OTP to phone number via Firebase
     * 
     * @param string $phone
     * @param string $otp
     * @return bool
     */
    public function sendOtp(string $phone, string $otp): bool
    {
        try {
            // Format phone number with country code if not present
            $phone = $this->formatPhoneNumber($phone);

            // Firebase Cloud Messaging endpoint
            $endpoint = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";

            // Create message payload
            // Note: This approach sends via Cloud Messaging to device tokens
            // For production, use Firebase's REST API with device registration
            $message = [
                'message' => [
                    'notification' => [
                        'title' => 'Pronto OTP',
                        'body' => "Your Pronto verification code is: {$otp}",
                    ],
                    'data' => [
                        'otp' => $otp,
                        'phone' => $phone,
                        'timestamp' => now()->toDateTimeString(),
                    ],
                    // For testing: send to topic instead of device token
                    'topic' => 'otp_verification',
                ]
            ];

            // Note: For production, you need to:
            // 1. Get the user's device token from the mobile app
            // 2. Replace 'topic' with 'token' => $deviceToken
            // 3. Or use "to" => $deviceToken

            Log::info('Firebase SMS Service: Sending OTP', [
                'phone' => $phone,
                'otp' => $otp,
            ]);

            // For now, log the OTP (development/testing)
            // In production, send via actual Firebase setup
            $this->logOtpForDevelopment($phone, $otp);

            return true;
        } catch (\Exception $e) {
            Log::error('Firebase SMS Service Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Format phone number with country code
     * 
     * @param string $phone
     * @return string
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Remove any non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);

        // If phone doesn't start with +, add country code
        // Assuming India (+91) as default
        if (strlen($phone) == 10) {
            $phone = '+91' . $phone;
        } elseif (strlen($phone) == 12 && strpos($phone, '91') === 0) {
            $phone = '+' . $phone;
        }

        return $phone;
    }

    /**
     * Log OTP for development/testing
     * In production, user would receive SMS via Firebase
     * 
     * @param string $phone
     * @param string $otp
     * @return void
     */
    private function logOtpForDevelopment(string $phone, string $otp): void
    {
        $message = "📱 OTP for {$phone}: {$otp}";
        
        Log::channel('stack')->info($message);
        
        // Also log to a separate file for easy access during testing
        if (app()->environment('local')) {
            file_put_contents(
                storage_path('logs/otp.log'),
                "[" . now()->toDateTimeString() . "] {$message}\n",
                FILE_APPEND
            );
        }
    }
}
