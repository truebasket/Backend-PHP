<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) == 12 && str_starts_with($phone, '91')) {
            $phone = substr($phone, 2);
        }
        return $phone;
    }

    private function assertValidNormalizedPhone(string $phone): void
    {
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            throw ValidationException::withMessages([
                'phone' => ['Phone number must be 10 digits.']
            ]);
        }
    }

    // Step 1: Enter phone → send OTP (no name required)
    public function sendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:10|max:15',
        ]);

        $phone = $this->normalizePhone($validated['phone']);
        $this->assertValidNormalizedPhone($phone);

        $user = User::where('phone', $phone)->first();

        if (!$user) {
            $user = User::create(['phone' => $phone]);
        }

        $user->update([
            'otp'            => '123456',
            'otp_expires_at' => now()->addMinutes(20),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully',
            'data'    => [
                'phone'      => $phone,
                'expires_in' => 1200,
            ],
        ]);
    }

    // Step 2: Enter OTP → if new user return needs_name, if existing return token
    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:10|max:15',
            'otp'   => 'required|string|size:6',
        ]);

        $phone = $this->normalizePhone($validated['phone']);
        $user  = User::where('phone', $phone)->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        if ($user->otp !== $validated['otp']) {
            return response()->json(['success' => false, 'message' => 'Invalid OTP'], 401);
        }

        if ($user->otp_expires_at && now()->isAfter($user->otp_expires_at)) {
            return response()->json(['success' => false, 'message' => 'OTP expired'], 401);
        }

        $user->update(['otp' => null, 'otp_expires_at' => null]);

        // New user — no name yet, ask Flutter to show name screen
        if (empty($user->name)) {
            return response()->json([
                'success' => true,
                'message' => 'OTP verified',
                'data'    => [
                    'is_new_user' => true,
                    'needs_name'  => true,
                    'phone'       => $phone,
                ],
            ]);
        }

        // Existing user — return token directly
        $apiToken = 'pronto_' . Str::random(60);
        $user->update([
            'api_token'           => $apiToken,
            'api_token_created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data'    => [
                'is_new_user' => false,
                'needs_name'  => false,
                'user'        => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'phone' => $user->phone,
                ],
                'token'      => $apiToken,
                'token_type' => 'Bearer',
                'status'     => 'user',
            ],
        ]);
    }

    // Step 3 (new users only): Enter name → return token
    public function setName(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:10|max:15',
            'name'  => 'required|string|max:100',
        ]);

        $phone = $this->normalizePhone($validated['phone']);
        $user  = User::where('phone', $phone)->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $apiToken = 'pronto_' . Str::random(60);

        $user->update([
            'name'                => $validated['name'],
            'api_token'           => $apiToken,
            'api_token_created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data'    => [
                'user'       => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'phone' => $user->phone,
                ],
                'token'      => $apiToken,
                'token_type' => 'Bearer',
                'status'     => 'user',
            ],
        ]);
    }

    public function resendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|min:10|max:15',
        ]);

        $phone = $this->normalizePhone($validated['phone']);
        $user  = User::where('phone', $phone)->first();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $user->update([
            'otp'            => '123456',
            'otp_expires_at' => now()->addMinutes(20),
        ]);

        return response()->json(['success' => true, 'message' => 'OTP resent successfully']);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Not authenticated'], 401);
        }

        $user->update(['api_token' => null, 'api_token_created_at' => null]);

        return response()->json(['success' => true, 'message' => 'Logged out successfully']);
    }
}
