<?php

namespace App\Http\Controllers\Partner;

use App\Models\Partner;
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

        // Store photo
        $file = $validated['photo'];
        $fileName = 'partner_' . $partner->id . '_' . time() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs('profile_photos/partners', $fileName, 'public');

        $photoUrl = asset('storage/' . $path);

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
}
