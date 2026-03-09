<?php

namespace App\Http\Controllers\Partner;

use App\Models\Partner;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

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

        // Store file
        $fileName = 'id_proof_' . $partner->id . '_' . time() . '.' . $validated['id_proof']->extension();
        $path = $validated['id_proof']->storeAs('profile_documents/partners/id_proof', $fileName, 'public');

        // Update partner
        $partner->update([
            'id_proof_path' => $path,
            'id_proof_url' => url('storage/' . $path),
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
        $validated = $request->validate([
            'other_proof' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
            'other_proof_type' => 'required|in:utility_bill,bank_statement'
        ]);

        $partner = $request->partner();

        // Store file
        $fileName = 'other_proof_' . $partner->id . '_' . time() . '.' . $validated['other_proof']->extension();
        $path = $validated['other_proof']->storeAs('profile_documents/partners/other_proof', $fileName, 'public');

        // Update partner
        $partner->update([
            'other_proof_path' => $path,
            'other_proof_url' => url('storage/' . $path),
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
     * Update emergency contact
     */
    public function updateEmergencyContact(Request $request)
    {
        $validated = $request->validate([
            'emergency_contact' => 'required|string|regex:/^[0-9]{10}$/'
        ]);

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
     * Get verification status
     */
    public function getVerificationStatus(Request $request)
    {
        $partner = $request->partner();

        $isProfessionalComplete = !empty($partner->experience) &&
                                  !empty($partner->available_days) &&
                                  !empty($partner->preferred_time_slots) &&
                                  !empty($partner->preferred_working_area);

        $isIdVerified = !empty($partner->id_proof_path) &&
                        !empty($partner->other_proof_path) &&
                        !empty($partner->emergency_contact);

        return response()->json([
            'success' => true,
            'data' => [
                'profile_complete' => !empty($partner->name) && !empty($partner->gender) && !empty($partner->age),
                'professional_details_complete' => $isProfessionalComplete,
                'documents_uploaded' => [
                    'id_proof' => !empty($partner->id_proof_path),
                    'other_proof' => !empty($partner->other_proof_path),
                    'emergency_contact' => !empty($partner->emergency_contact)
                ],
                'overall_verification_status' => $isIdVerified ? 'Verified' : 'Pending',
                'is_ready_to_accept_bookings' => $partner->is_professional_complete && $isIdVerified
            ]
        ]);
    }
}
