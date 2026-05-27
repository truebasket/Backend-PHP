<?php

namespace App\Http\Controllers\Partner;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Validation\ValidationException;

class PartnerProfessionalController extends Controller
{
    /**
     * Get professional details
     */
    public function getProfessionalDetails(Request $request)
    {
        $partner = $request->partner();

        return response()->json([
            'success' => true,
            'data' => [
                'experience' => $partner->experience,
                'available_days' => $partner->available_days ?? [],
                'preferred_time_slots' => $partner->preferred_time_slots ?? [],
                'preferred_working_area' => $partner->preferred_working_area,
                'is_professional_complete' => $partner->is_professional_complete
            ]
        ]);
    }

    /**
     * Update professional details
     */
    public function updateProfessionalDetails(Request $request)
    {
        $validated = $request->validate([
            'experience' => 'required|string',
            'available_days' => 'required|array|min:1',
            'available_days.*' => 'in:M,T,W,T,F,S,S',
            'preferred_time_slots' => 'required|array|min:1',
            'preferred_time_slots.*' => 'in:Morning,Afternoon,Night',
            'preferred_working_area' => 'required|string|max:255'
        ]);

        $partner = $request->partner();
        $partner->update([
            'experience' => $validated['experience'],
            'available_days' => $validated['available_days'],
            'preferred_time_slots' => $validated['preferred_time_slots'],
            'preferred_working_area' => $validated['preferred_working_area']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Professional details updated successfully',
            'data' => [
                'experience' => $partner->experience,
                'available_days' => $partner->available_days,
                'preferred_time_slots' => $partner->preferred_time_slots,
                'preferred_working_area' => $partner->preferred_working_area,
                'is_professional_complete' => $partner->is_professional_complete
            ]
        ]);
    }

    /**
     * Upload ID proof
     */
    public function uploadIdProof(Request $request)
    {
        $validated = $request->validate([
            'id_proof' => 'required|file|image|max:5120', // 5MB
            'id_proof_type' => 'required|in:passport,aadhar,voter_id'
        ]);

        $partner = $request->partner();

        // Store into public/storage/ — real folder Apache serves directly on cPanel
        $fileName = 'id_proof_' . $partner->id . '_' . time() . '.' . $validated['id_proof']->extension();
        $path = $validated['id_proof']->storeAs('profile_documents/partners/id_proof', $fileName, 'public_storage');

        // Update partner
        $partner->update([
            'id_proof_path' => $path,
            'id_proof_url' => url('public/storage/' . $path),
            'id_proof_type' => $validated['id_proof_type']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ID proof uploaded successfully',
            'data' => [
                'id_proof_path' => $path,
                'id_proof_url' => $partner->id_proof_url,
                'id_proof_type' => $validated['id_proof_type']
            ]
        ]);
    }

    /**
     * Upload other proof (utility bill, bank statement)
     */
    public function uploadOtherProof(Request $request)
    {
        try {
            $validated = $request->validate([
                'other_proof' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
                'other_proof_type' => 'required|in:utility_bill,bank_statement'
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }

        $partner = $request->partner();

        // Store into public/storage/ — real folder Apache serves directly on cPanel
        $fileName = 'other_proof_' . $partner->id . '_' . time() . '.' . $validated['other_proof']->extension();
        $path = $validated['other_proof']->storeAs('profile_documents/partners/other_proof', $fileName, 'public_storage');

        // Update partner
        $partner->update([
            'other_proof_path' => $path,
            'other_proof_url' => url('public/storage/' . $path),
            'other_proof_type' => $validated['other_proof_type']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Other proof uploaded successfully',
            'data' => [
                'other_proof_path' => $path,
                'other_proof_url' => $partner->other_proof_url,
                'other_proof_type' => $validated['other_proof_type']
            ]
        ]);
    }

    /**
     * Submit partner profile for admin review
     * Called when partner taps "Next" on the Verification screen
     */
    public function submitProfile(Request $request)
    {
        $partner = $request->partner();

        // Check that at least the basic profile is filled
        if (empty($partner->name) || empty($partner->phone)) {
            return response()->json([
                'success' => false,
                'message' => 'Please complete your basic profile before submitting'
            ], 422);
        }

        $partner->update([
            'profile_submitted'    => true,
            'profile_submitted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profile submitted successfully',
            'data' => [
                'profile_submitted'          => true,
                'profile_submitted_at'       => $partner->profile_submitted_at->format('Y-m-d H:i:s'),
                'verification_status'        => 'pending',
                'message'                    => 'Your Profile is under review. Verification takes 12-24 hours.',
            ]
        ], 200);
    }

    /**
     * Update emergency contact
     */
    public function updateEmergencyContact(Request $request)
    {
        try {
            $validated = $request->validate([
                // Accept optional leading + and 10-15 digits (international numbers)
                'emergency_contact' => ['required','string','regex:/^\+?[0-9]{10,15}$/'],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }

        $partner = $request->partner();
        $partner->update([
            'emergency_contact' => $validated['emergency_contact']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Emergency contact updated successfully',
            'data' => [
                'emergency_contact' => $partner->emergency_contact
            ]
        ]);
    }

    /**
     * Get verification status — powers the "Check Status" / Verification Status page
     * Returns a detailed checklist matching the Figma verification screen
     */
    public function getVerificationStatus(Request $request)
    {
        $partner = $request->partner();

        $isProfileSubmitted = (bool) $partner->profile_submitted;

        // Derive individual checklist item statuses
        // Identity Proof (Aadhar / Voter ID / Passport)
        if ($partner->is_id_verified) {
            $identityStatus = 'verified';
        } elseif (!empty($partner->id_proof_path) && $isProfileSubmitted) {
            $identityStatus = 'under_review';
        } else {
            $identityStatus = 'pending';
        }

        // Address Proof (utility bill / bank statement)
        // admin sets is_id_verified when both docs cleared; until then derive from upload
        if ($partner->is_id_verified) {
            $addressStatus = 'verified';
        } elseif (!empty($partner->other_proof_path) && $isProfileSubmitted) {
            $addressStatus = 'under_review';
        } else {
            $addressStatus = 'pending';
        }

        // Background Check is always a manual step done by admin
        $backgroundStatus = $partner->is_verified ? 'verified' : 'pending';

        // Bank Account Details
        $bankStatus = !empty($partner->bank_account_number) ? 'filled' : 'pending';

        $overallStatus = $partner->is_verified
            ? 'verified'
            : ($isProfileSubmitted ? 'pending' : 'incomplete');

        return response()->json([
            'success' => true,
            'data' => [
                'overall_status'              => $overallStatus,
                'is_verified'                 => (bool) $partner->is_verified,
                'profile_submitted'           => $isProfileSubmitted,
                'profile_submitted_at'        => $partner->profile_submitted_at?->format('Y-m-d H:i:s'),
                'is_ready_to_accept_bookings' => $partner->is_professional_complete && $partner->is_verified,

                // Header info for the Verification Status screen
                'header' => $partner->is_verified
                    ? [
                        'title'                => 'Verification Complete',
                        'subtitle'             => null,
                        'estimated_completion' => null,
                        'description'          => 'Your account is verified. You can now accept bookings.',
                    ]
                    : [
                        'title'                => 'Verification in Progress',
                        'subtitle'             => 'Estimated completion: 24-48 hours',
                        'estimated_completion' => '24-48 hours',
                        'description'          => 'Our team is carefully reviewing your documents to ensure the highest safety standards for our community.',
                    ],

                // Checklist items for the Figma verification checklist UI
                'checklist' => [
                    [
                        'key'         => 'identity_proof',
                        'label'       => 'Identity Proof (Aadhar/Voter ID)',
                        'status'      => $identityStatus,   // verified | under_review | pending
                        'uploaded'    => !empty($partner->id_proof_path),
                        'doc_type'    => $partner->id_proof_type,
                    ],
                    [
                        'key'         => 'address_proof',
                        'label'       => 'Address Proof',
                        'status'      => $addressStatus,
                        'uploaded'    => !empty($partner->other_proof_path),
                        'doc_type'    => $partner->other_proof_type,
                    ],
                    [
                        'key'         => 'background_check',
                        'label'       => 'Background Check',
                        'status'      => $backgroundStatus,
                        'uploaded'    => false,
                        'doc_type'    => null,
                    ],
                    [
                        'key'         => 'bank_account',
                        'label'       => 'Bank Account Details',
                        'status'      => $bankStatus,   // filled | pending
                        'uploaded'    => !empty($partner->bank_account_number),
                        'action_api'  => '/api/partner/bank-account',
                        'method'      => 'PUT',
                    ],
                ],

                // Banner shown on dashboard / pending screen
                'banner' => $partner->is_verified
                    ? null
                    : ($isProfileSubmitted
                        ? ['type' => 'warning', 'title' => 'Verification Pending', 'message' => 'Our team is reviewing your documents. It usually takes 12-24 hours.']
                        : ['type' => 'info',    'title' => 'Complete Your Profile', 'message' => 'Please fill in all required details and submit your profile.']
                    ),
            ]
        ]);
    }
}
