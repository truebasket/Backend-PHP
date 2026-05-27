<?php

namespace App\Http\Controllers\Partner;

use App\Models\Partner;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;

class PartnerAuthController extends Controller
{
    // Returns which onboarding step the partner is on
    private function getOnboardingStep(Partner $partner): string
    {
        if (!$partner->is_professional_complete) return 'professional_details';
        if (!$partner->id_proof_path)            return 'id_proof';
        if (!$partner->other_proof_path)         return 'other_proof';
        if (!$partner->profile_submitted)        return 'submit_profile';
        return 'complete';
    }

    // Step 1: Enter phone → send OTP (no name required)
    public function sendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^[0-9]{10}$/',
        ]);

        $partner = Partner::where('phone', $validated['phone'])->first();

        if (!$partner) {
            $partner = Partner::create([
                'phone'     => $validated['phone'],
                'is_active' => true,
            ]);
        }

        $partner->update([
            'otp'            => '123456',
            'otp_expires_at' => now()->addMinutes(20),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully',
            'data'    => ['phone' => $validated['phone']],
        ]);
    }

    // Step 2: Enter OTP
    // New partner (no name)          → needs_name: true  (no token)
    // Existing, incomplete docs      → token + onboarding_step
    // Existing, docs complete        → token + onboarding_complete: true
    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^[0-9]{10}$/',
            'otp'   => 'required|string|size:6',
        ]);

        $partner = Partner::where('phone', $validated['phone'])->first();

        if (!$partner) {
            return response()->json(['success' => false, 'message' => 'Partner not found'], 404);
        }

        if ($partner->otp !== $validated['otp']) {
            return response()->json(['success' => false, 'message' => 'Invalid OTP'], 401);
        }

        if ($partner->otp_expires_at && $partner->otp_expires_at->isPast()) {
            return response()->json(['success' => false, 'message' => 'OTP expired'], 401);
        }

        $partner->update(['otp' => null, 'otp_expires_at' => null]);

        // New partner — no name yet, ask Flutter to show name screen
        if (empty($partner->name)) {
            return response()->json([
                'success' => true,
                'message' => 'OTP verified',
                'data'    => [
                    'is_new_partner' => true,
                    'needs_name'     => true,
                    'phone'          => $validated['phone'],
                ],
            ]);
        }

        // Existing partner — generate token
        $apiToken = 'partner_' . Str::random(60);
        $partner->update([
            'api_token'            => $apiToken,
            'api_token_created_at' => now(),
        ]);

        $step             = $this->getOnboardingStep($partner);
        $onboardingComplete = $step === 'complete';

        return response()->json([
            'success' => true,
            'message' => $onboardingComplete ? 'Login successful' : 'OTP verified — complete your profile',
            'data'    => [
                'is_new_partner'      => false,
                'needs_name'          => false,
                'onboarding_complete' => $onboardingComplete,
                'onboarding_step'     => $onboardingComplete ? null : $step,
                'partner'             => [
                    'id'    => $partner->id,
                    'name'  => $partner->name,
                    'phone' => $partner->phone,
                ],
                'token'      => $apiToken,
                'token_type' => 'Bearer',
                'status'     => 'partner',
            ],
        ]);
    }

    // Step 3 (new partners only): Enter name → token + redirect to documents
    public function setName(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^[0-9]{10}$/',
            'name'  => 'required|string|max:100',
        ]);

        $partner = Partner::where('phone', $validated['phone'])->first();

        if (!$partner) {
            return response()->json(['success' => false, 'message' => 'Partner not found'], 404);
        }

        $apiToken = 'partner_' . Str::random(60);

        $partner->update([
            'name'                 => $validated['name'],
            'api_token'            => $apiToken,
            'api_token_created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Name saved — please complete your profile',
            'data'    => [
                'onboarding_complete' => false,
                'onboarding_step'     => 'professional_details',
                'partner'             => [
                    'id'    => $partner->id,
                    'name'  => $partner->name,
                    'phone' => $partner->phone,
                ],
                'token'      => $apiToken,
                'token_type' => 'Bearer',
                'status'     => 'partner',
            ],
        ]);
    }

    public function resendOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|regex:/^[0-9]{10}$/',
        ]);

        $partner = Partner::where('phone', $validated['phone'])->first();

        if (!$partner) {
            return response()->json(['success' => false, 'message' => 'Partner not found'], 404);
        }

        $partner->update([
            'otp'            => '123456',
            'otp_expires_at' => now()->addMinutes(20),
        ]);

        return response()->json(['success' => true, 'message' => 'OTP resent successfully']);
    }

    public function logout(Request $request)
    {
        $partner = $request->partner();

        $partner->update(['api_token' => null, 'api_token_created_at' => null]);

        return response()->json(['success' => true, 'message' => 'Logged out successfully']);
    }
}
