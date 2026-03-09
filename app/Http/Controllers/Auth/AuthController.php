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
     * Normalize phone number to 10-digit format
     * Remove country code if present
     * 
     * @param string $phone
     * @return string
     */
    private function normalizePhone(string $phone): string
    {
        // Remove any non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If 12 digits and starts with 91 (India code), remove country code
        if (strlen($phone) == 12 && substr($phone, 0, 2) === '91') {
            $phone = substr($phone, 2);
        }
        
        return $phone;
    }

    /**
     * Send OTP to user's phone number for login
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'phone' => 'required|string|min:10|max:15',
                'phone_code' => 'nullable|string',
            ]);

            // Normalize phone number
            $phone = $this->normalizePhone($validated['phone']);

            // Check if user exists by phone number
            $user = User::where('phone', $phone)->first();

            if (!$user) {
                // Create new user if doesn't exist
                $user = User::create([
                    'phone' => $phone,
                    'name' => 'User',
                ]);
            }

            // Generate 6-digit OTP
            $otp = rand(100000, 999999);

            // Store OTP in user model (you can use cache or database)
            // Here we're storing it in-memory (for production, use cache or separate OTP table)
            $user->update([
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
            ]);

            // Send OTP via Firebase SMS
            try {
                $this->smsService->sendOtp($phone, (string)$otp);
            } catch (\Exception $e) {
                Log::warning('Failed to send OTP SMS: ' . $e->getMessage());
                // Continue even if SMS fails - OTP is still stored
            }

            return response()->json([
                'success' => true,
                'message' => 'OTP sent successfully',
                'data' => [
                    'phone' => $phone,
                    'expires_in' => 600, // 10 minutes in seconds
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify OTP and authenticate user
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function verifyOtp(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'phone' => 'required|string|min:10|max:15',
                'otp' => 'required|string|min:6|max:6',
            ]);

            // Normalize phone number
            $phone = $this->normalizePhone($validated['phone']);

            // Find user by phone
            $user = User::where('phone', $phone)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Check if OTP is expired
            if ($user->otp_expires_at && now()->isAfter($user->otp_expires_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'OTP has expired'
                ], 401);
            }

            // Verify OTP
            if ($user->otp != $validated['otp']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid OTP'
                ], 401);
            }

            // Clear OTP
            $user->update([
                'otp' => null,
                'otp_expires_at' => null,
            ]);

            // Generate API token
            $tokenData = $this->tokenService->generateToken($user);

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'phone' => $user->phone,
                        'email' => $user->email,
                    ],
                    'token' => $tokenData['token'],
                    'token_type' => $tokenData['type']
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Resend OTP to user's phone number
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resendOtp(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'phone' => 'required|string|min:10|max:15',
            ]);

            // Normalize phone number
            $phone = $this->normalizePhone($validated['phone']);

            // Find user by phone
            $user = User::where('phone', $phone)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Generate new 6-digit OTP
            $otp = rand(100000, 999999);

            // Store new OTP in user model
            $user->update([
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
            ]);

            // Send OTP via Firebase SMS
            try {
                $this->smsService->sendOtp($phone, (string)$otp);
            } catch (\Exception $e) {
                Log::warning('Failed to resend OTP SMS: ' . $e->getMessage());
                // Continue even if SMS fails - OTP is still stored
            }

            return response()->json([
                'success' => true,
                'message' => 'OTP resent successfully',
                'data' => [
                    'phone' => $phone,
                    'expires_in' => 600, // 10 minutes in seconds
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Logout user and revoke token
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        try {
            // Get user from token
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Not authenticated'
                ], 401);
            }

            // Revoke token
            $this->tokenService->revokeToken($user);

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Logout error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }
}
