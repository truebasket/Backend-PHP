<?php

namespace App\Http\Controllers\User;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    /**
     * Get user profile
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request)
    {
        try {
            $user = $request->user();
            $image = $this->buildImagePayload($request, $user->photo_url ?? null);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'status' => 'user',
                    'photo_url' => $user->photo_url ?? null,
                    'image_url' => $image['image_url'],
                    'image' => $image['image'],
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get profile error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving profile'
            ], 500);
        }
    }

    /**
     * Update user profile
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'nullable|string|max:255',
                'email' => 'nullable|email|max:255|unique:users,email,' . $request->user()->id,
                'phone' => 'nullable|string|min:10|max:15|unique:users,phone,' . $request->user()->id,
                'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            ]);

            $user = $request->user();

            // Update only provided fields
            if (isset($validated['name'])) {
                $user->name = $validated['name'];
            }
            if (isset($validated['email'])) {
                $user->email = $validated['email'];
            }
            if (isset($validated['phone'])) {
                $user->phone = $validated['phone'];
            }

            // Supports multipart/form-data with optional photo file.
            if ($request->hasFile('photo')) {
                if ($user->photo_path && Storage::disk('public_storage')->exists($user->photo_path)) {
                    Storage::disk('public_storage')->delete($user->photo_path);
                }

                $photoPath = $request->file('photo')->store('profile_photos/' . $user->id, 'public_storage');
                $user->photo_path = $photoPath;
                $user->photo_url = url('public/storage/' . $photoPath);
            }

            $user->save();
            $image = $this->buildImagePayload($request, $user->photo_url ?? null);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'status' => 'user',
                    'photo_url' => $user->photo_url ?? null,
                    'image_url' => $image['image_url'],
                    'image' => $image['image'],
                    'updated_at' => $user->updated_at
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update profile error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating profile'
            ], 500);
        }
    }

    /**
     * Upload profile photo
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadProfilePhoto(Request $request)
    {
        try {
            $request->validate([
                'photo' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB max
            ]);

            $user = $request->user();

            // Delete old photo if exists
            if ($user->photo_path && Storage::disk('public_storage')->exists($user->photo_path)) {
                Storage::disk('public_storage')->delete($user->photo_path);
            }

            // Store into public/storage/ — real folder Apache serves directly on cPanel
            $photoPath = $request->file('photo')->store('profile_photos/' . $user->id, 'public_storage');
            $photoUrl = url('public/storage/' . $photoPath);

            // Update user record
            $user->photo_path = $photoPath;
            $user->photo_url = $photoUrl;
            $user->save();
            $image = $this->buildImagePayload($request, $photoUrl);

            return response()->json([
                'success' => true,
                'message' => 'Profile photo uploaded successfully',
                'data' => [
                    'photo_url' => $photoUrl,
                    'photo_path' => $photoPath,
                    'image_url' => $image['image_url'],
                    'image' => $image['image'],
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Upload photo error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error uploading photo'
            ], 500);
        }
    }

    private function normalizeImagePath(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $path = trim($value);

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? $urlPath : $path;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'storage/')) {
            return $path;
        }

        if (str_starts_with($path, 'profile_photos/')) {
            return 'storage/' . $path;
        }

        return $path;
    }

    private function buildImagePayload(Request $request, ?string $value): array
    {
        $normalized = $this->normalizeImagePath($value);

        if (empty($normalized)) {
            return [
                'image_url' => null,
                'image' => null,
            ];
        }

        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return [
                'image_url' => $normalized,
                'image' => $normalized,
            ];
        }

        return [
            'image_url' => $normalized,
            'image' => rtrim($request->getSchemeAndHttpHost(), '/') . '/' . ltrim($normalized, '/'),
        ];
    }
}
