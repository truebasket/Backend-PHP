<?php

namespace App\Http\Controllers\Partner;

use App\Models\Service;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PartnerProfileController extends Controller
{
    public function getProfile(Request $request)
    {
        $partner = $request->partner();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $partner->id,
                'phone' => $partner->phone,
                'name' => $partner->name,
                'status' => 'partner',
                'gender' => $partner->gender,
                'age' => $partner->age,
                'bio' => $partner->bio,
                'photo_url' => $partner->photo_url,
                'services' => $partner->services ?? [],
                'rating' => $partner->rating,
                'reviews_count' => $partner->reviews_count,
                'total_jobs' => $partner->total_jobs,
                'is_verified' => $partner->is_verified,
                'created_at' => $partner->created_at
            ]
        ], 200);
    }

    public function updateProfile(Request $request)
    {
        $partner = $request->partner();

        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'gender' => 'nullable|in:Male,Female',
            'age' => 'nullable|integer|min:18|max:80',
            'bio' => 'nullable|string|max:500',
            'services' => 'nullable|array',
            'services.*' => 'integer|exists:services,id'
        ]);

        $partner->update(array_filter($validated));

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'id' => $partner->id,
                'name' => $partner->name,
                'status' => 'partner',
                'gender' => $partner->gender,
                'age' => $partner->age,
                'bio' => $partner->bio,
                'services' => $partner->services ?? [],
                'updated_at' => $partner->updated_at
            ]
        ], 200);
    }

    public function uploadPhoto(Request $request)
    {
        $partner = $request->partner();

        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120'
        ]);

        // Store into public/storage/ — real folder Apache serves directly on cPanel
        $file = $validated['photo'];
        $fileName = 'partner_' . $partner->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('profile_photos/partners', $fileName, 'public_storage');

        $photoUrl = url('public/storage/' . $path);

        $partner->update([
            'photo_path' => $path,
            'photo_url' => $photoUrl
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Photo uploaded successfully',
            'data' => [
                'id' => $partner->id,
                'photo_path' => $path,
                'photo_url' => $photoUrl
            ]
        ], 201);
    }

    /**
     * Profile tab page data (My Profile screen)
     */
    public function getProfileOverview(Request $request)
    {
        $partner = $request->partner();

        $jobsDone = (int) ($partner->total_jobs ?? 0);
        $rating = round((float) ($partner->rating ?? 0), 1);
        $reviewsCount = (int) ($partner->reviews_count ?? 0);

        $totalEarnings = \App\Models\Booking::where('partner_id', $partner->id)
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->sum('total');

        $experienceDisplay = $partner->experience ?: 'Not set';

        return response()->json([
            'success' => true,
            'data' => [
                'profile' => [
                    'id' => $partner->id,
                    'name' => $partner->name,
                    'phone' => $partner->phone,
                    'status' => 'partner',
                    'photo_url' => $partner->photo_url,
                    'rating' => $rating,
                    'reviews_count' => $reviewsCount,
                ],
                'quick_stats' => [
                    'jobs_done' => $jobsDone,
                    'experience' => $experienceDisplay,
                    'earnings' => round($totalEarnings, 2),
                    'currency' => '₹',
                ],
                'account_settings' => [
                    [
                        'key' => 'personal_information',
                        'title' => 'Personal Information',
                        'action_api' => '/api/partner/profile',
                        'method' => 'PUT',
                    ],
                    [
                        'key' => 'service_preferences',
                        'title' => 'Service Preferences',
                        'action_api' => '/api/partner/profile',
                        'method' => 'PUT',
                    ],
                    [
                        'key' => 'availability_timings',
                        'title' => 'Availability & Timings',
                        'action_api' => '/api/partner/professional-details',
                        'method' => 'PUT',
                    ],
                    [
                        'key' => 'bank_account_details',
                        'title' => 'Bank Account Details',
                        'action_api' => '/api/partner/bank-account',
                        'method' => 'GET',
                    ],
                    [
                        'key' => 'document_verification',
                        'title' => 'Document & Verification',
                        'action_api' => '/api/partner/verification-status',
                        'method' => 'GET',
                    ],
                    [
                        'key' => 'help_support',
                        'title' => 'Help & Support',
                        'action_api' => '/api/partner/help-support',
                        'method' => 'GET',
                    ],
                ],
            ]
        ], 200);
    }

    /**
     * GET /api/partner/service-preferences
     * Returns all active services with is_selected flag for the partner
     */
    public function getServicePreferences(Request $request)
    {
        $partner = $request->partner();

        // Partner's currently selected service IDs
        $selectedIds = $partner->services ?? [];

        $services = Service::where('is_active', true)
            ->orderBy('name')
            ->get();

        $data = $services->map(fn($s) => [
            'id'          => $s->id,
            'name'        => $s->name,
            'category'    => $s->category,
            'image_url'   => $s->image_url,
            'is_selected' => in_array($s->id, $selectedIds),
        ]);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ], 200);
    }

    /**
     * PUT /api/partner/service-preferences
     * Update partner's selected services
     */
    public function updateServicePreferences(Request $request)
    {
        $partner = $request->partner();

        $validated = $request->validate([
            'service_ids'   => 'required|array',
            'service_ids.*' => 'integer|exists:services,id',
        ]);

        $partner->update(['services' => $validated['service_ids']]);

        // Return the updated full list with is_selected flags
        $services = Service::where('is_active', true)
            ->orderBy('name')
            ->get();

        $data = $services->map(fn($s) => [
            'id'          => $s->id,
            'name'        => $s->name,
            'category'    => $s->category,
            'image_url'   => $s->image_url,
            'is_selected' => in_array($s->id, $validated['service_ids']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Service preferences updated successfully.',
            'data'    => $data,
        ], 200);
    }

    /**
     * GET /api/partner/bank-account
     * Returns partner's current bank account details
     */
    public function getBankDetails(Request $request)
    {
        $partner = $request->partner();

        return response()->json([
            'success' => true,
            'data' => [
                'account_holder_name' => $partner->bank_account_holder_name,
                'bank_name'           => $partner->bank_name,
                'account_number'      => $partner->bank_account_number,
                'ifsc_code'           => $partner->bank_ifsc_code,
                'branch_name'         => $partner->bank_branch_name,
                'is_filled'           => !empty($partner->bank_account_number),
            ]
        ], 200);
    }

    /**
     * PUT /api/partner/bank-account
     * Add or update partner's bank account details
     */
    public function updateBankDetails(Request $request)
    {
        $partner = $request->partner();

        $validated = $request->validate([
            'account_holder_name' => 'required|string|max:100',
            'bank_name'           => 'required|string|max:100',
            'account_number'      => 'required|string|max:30',
            'ifsc_code'           => 'required|string|max:20',
            'branch_name'         => 'nullable|string|max:100',
        ]);

        $partner->update([
            'bank_account_holder_name' => $validated['account_holder_name'],
            'bank_name'                => $validated['bank_name'],
            'bank_account_number'      => $validated['account_number'],
            'bank_ifsc_code'           => $validated['ifsc_code'],
            'bank_branch_name'         => $validated['branch_name'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bank account details updated successfully.',
            'data' => [
                'account_holder_name' => $partner->bank_account_holder_name,
                'bank_name'           => $partner->bank_name,
                'account_number'      => $partner->bank_account_number,
                'ifsc_code'           => $partner->bank_ifsc_code,
                'branch_name'         => $partner->bank_branch_name,
            ]
        ], 200);
    }
}
