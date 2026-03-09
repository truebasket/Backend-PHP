<?php

namespace App\Http\Controllers\Partner;

use App\Models\Partner;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class PartnerAuthController extends Controller
{
    public function login(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^[0-9]{10}$/'
        ]);

        // Find or create partner
        $partner = Partner::firstOrCreate(
            ['phone' => $validated['phone']],
            ['is_active' => true]
        );

        // Generate OTP (static for development)
        $otp = '123456';
        $expiresAt = now()->addMinutes(10);

        // Store OTP
        $partner->update([
            'otp' => $otp,
            'otp_expires_at' => $expiresAt
        ]);

        // Log OTP for testing
        Log::info("OTP for Partner {$validated['phone']}: {$otp}");

        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully',
            'data' => [
                'phone' => $validated['phone'],
                'otp_expires_at' => $expiresAt->format('Y-m-d H:i:s')
            ]
        ], 200);
    }

    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^[0-9]{10}$/',
            'otp' => 'required|string|size:6'
        ]);

        // Find partner
        $partner = Partner::where('phone', $validated['phone'])->first();

        if (!$partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner not found'
            ], 404);
        }

        // Check OTP
        if ($partner->otp !== $validated['otp']) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid OTP'
            ], 400);
        }

        // Check OTP expiration
        if ($partner->otp_expires_at && $partner->otp_expires_at->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'OTP has expired'
            ], 400);
        }

        // Generate API token
        $apiToken = 'partner_' . Str::random(60);

        // Update partner with token
        $partner->update([
            'api_token' => $apiToken,
            'api_token_created_at' => now(),
            'otp' => null,
            'otp_expires_at' => null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully',
            'data' => [
                'id' => $partner->id,
                'phone' => $partner->phone,
                'name' => $partner->name,
                'api_token' => $apiToken
            ]
        ], 200);
    }

    public function resendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^[0-9]{10}$/'
        ]);

        $partner = Partner::where('phone', $validated['phone'])->first();

        if (!$partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner not found'
            ], 404);
        }

        // Generate new OTP
        $otp = '123456';
        $expiresAt = now()->addMinutes(10);

        $partner->update([
            'otp' => $otp,
            'otp_expires_at' => $expiresAt
        ]);

        // Log OTP for testing
        Log::info("OTP Resent for Partner {$validated['phone']}: {$otp}");

        return response()->json([
            'success' => true,
            'message' => 'OTP resent successfully',
            'data' => [
                'phone' => $validated['phone'],
                'otp_expires_at' => $expiresAt->format('Y-m-d H:i:s')
            ]
        ], 200);
    }

    public function logout(Request $request)
    {
        $partner = $request->partner();

        $partner->update([
            'api_token' => null,
            'api_token_created_at' => null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ], 200);
    }
}
