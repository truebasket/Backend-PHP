<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebaseSmsService;
use App\Services\TokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    protected $smsService;
    protected $tokenService;

    public function __construct(FirebaseSmsService $smsService, TokenService $tokenService)
    {
        $this->smsService = $smsService;
        $this->tokenService = $tokenService;
    }
    /**
 * Normalize phone number (remove country code, spaces, etc.)
 */
private function normalizePhone(string $phone): string
{
    $phone = preg_replace('/[^0-9]/', '', $phone);

    // Remove India country code (91)
    if (strlen($phone) == 12 && substr($phone, 0, 2) === '91') {
        $phone = substr($phone, 2);
    }

    return $phone;
}

/**
 * Validate normalized phone (must be 10 digits)
 */
private function assertValidNormalizedPhone(string $phone): void
{
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        throw ValidationException::withMessages([
            'phone' => ['Phone number must be 10 digits.']
        ]);
    }
}

    public function sendOtp(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:100',
        'phone' => 'required|string|min:10|max:15',
    ]);

    $phone = $this->normalizePhone($validated['phone']);
    $this->assertValidNormalizedPhone($phone);

    // Check user or create
    $user = User::where('phone', $phone)->first();

    if (!$user) {
        $user = User::create([
            'name' => $validated['name'],
            'phone' => $phone,
        ]);
    } else {
        // Update name if needed
        $user->update(['name' => $validated['name']]);
    }

    $otp = '123456';

    $user->update([
        'otp' => $otp,
        'otp_expires_at' => now()->addMinutes(20),
    ]);

    return response()->json([
        'success' => true,
        'message' => 'OTP sent successfully',
        'data' => [
            'phone' => $phone,
            'expires_in' => 1200
        ]
    ]);
}
public function verifyOtp(Request $request)
{
    $validated = $request->validate([
        'phone' => 'required|string|min:10|max:15',
        'otp' => 'required|string|size:6',
    ]);

    $phone = $this->normalizePhone($validated['phone']);

    $user = User::where('phone', $phone)->first();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    if ($user->otp !== $validated['otp']) {
        return response()->json([
            'success' => false,
            'message' => 'Invalid OTP'
        ], 401);
    }

    if ($user->otp_expires_at && now()->isAfter($user->otp_expires_at)) {
        return response()->json([
            'success' => false,
            'message' => 'OTP expired'
        ], 401);
    }

      // Generate Bearer Token (same as partner)
    $apiToken = 'pronto_' . Str::random(60);

    // Update user
    $user->update([
        'otp' => null,
        'otp_expires_at' => null,
        'api_token' => $apiToken,
        'api_token_created_at' => now(),
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Login successful',
        'data' => [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
            ],
            'token' => $apiToken,
            'token_type' => 'Bearer',
            'status' => 'user'
        ]
    ]);
}
public function resendOtp(Request $request)
{
    $validated = $request->validate([
        'phone' => 'required|string|min:10|max:15',
    ]);

    $phone = $this->normalizePhone($validated['phone']);

    $user = User::where('phone', $phone)->first();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'User not found'
        ], 404);
    }

    $otp = '123456';

    $user->update([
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
    $user = $request->user();

    if (!$user) {
        return response()->json([
            'success' => false,
            'message' => 'Not authenticated'
        ], 401);
    }

    $user->update([
        'api_token' => null,
        'api_token_created_at' => null,
    ]);

    return response()->json([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
}
}
