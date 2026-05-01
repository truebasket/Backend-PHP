<?php

namespace App\Http\Controllers\Partner;

use App\Models\Partner;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class PartnerAuthController extends Controller
{

    public function sendOtp(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:100',
        'phone' => 'required|string|regex:/^[0-9]{10}$/',
    ]);

    $partner = Partner::where('phone', $validated['phone'])->first();

    if (!$partner) {
        $partner = Partner::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'is_active' => true,
        ]);
    } else {
        $partner->update(['name' => $validated['name']]);
    }

    $otp = '123456';

    $partner->update([
        'otp' => $otp,
        'otp_expires_at' => now()->addMinutes(20),
    ]);

    return response()->json([
        'success' => true,
        'message' => 'OTP sent successfully',
        'data' => [
            'phone' => $validated['phone']
        ]
    ]);
}

public function verifyOtp(Request $request)
{
    $validated = $request->validate([
        'phone' => 'required|string|regex:/^[0-9]{10}$/',
        'otp' => 'required|string|size:6'
    ]);

    $partner = Partner::where('phone', $validated['phone'])->first();

    if (!$partner) {
        return response()->json([
            'success' => false,
            'message' => 'Partner not found'
        ], 404);
    }

    if ($partner->otp !== $validated['otp']) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid OTP'
        ], 401);
    }

    if ($partner->otp_expires_at && $partner->otp_expires_at->isPast()) {
        return response()->json([
            'success' => false,
            'message' => 'OTP expired'
        ], 401);
    }

    $apiToken = 'partner_' . Str::random(60);

    $partner->update([
        'api_token' => $apiToken,
        'api_token_created_at' => now(),
        'otp' => null,
        'otp_expires_at' => null,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Login successful',
        'data' => [
            'id' => $partner->id,
            'name' => $partner->name,
            'phone' => $partner->phone,
            'api_token' => $apiToken,
            'status' => 'partner'
        ]
    ]);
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

    $otp = '123456';

    $partner->update([
        'otp' => $otp,
        'otp_expires_at' => now()->addMinutes(20),
    ]);

    return response()->json([
        'success' => true,
        'message' => 'OTP resent successfully'
    ]);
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
