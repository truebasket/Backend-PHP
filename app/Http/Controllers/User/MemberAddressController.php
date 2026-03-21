<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\MemberAddress;
use App\Models\UserMember;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MemberAddressController extends Controller
{
    /**
     * Get all addresses for a specific member
     */
    public function index(Request $request, $memberId): JsonResponse
    {
        try {
            $user = $request->user();

            // Verify the member belongs to this user
            $member = UserMember::where('id', $memberId)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $addresses = MemberAddress::where('user_member_id', $member->id)
                ->orderBy('is_default', 'desc')
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $addresses,
                'count' => $addresses->count(),
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Member not found',
            ], 404);
        }
    }

    /**
     * Create a new address for a member
     */
    public function store(Request $request, $memberId): JsonResponse
    {
        try {
            $user = $request->user();

            // Verify the member belongs to this user
            $member = UserMember::where('id', $memberId)
                ->where('user_id', $user->id)
                ->firstOrFail();

            // Validate input
            $validated = $request->validate([
                'label' => 'required|string|in:Home,Office,Other',
                'apartment' => 'nullable|string|max:50',
                'floor' => 'nullable|string|max:50',
                'building_name' => 'nullable|string|max:100',
                'area' => 'nullable|string|max:100',
                'locality' => 'nullable|string|max:100',
                'city' => 'required|string|max:50',
                'state' => 'required|string|max:50',
                'postal_code' => 'nullable|string|max:20',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
                'is_default' => 'nullable|boolean',
            ]);

            $validated['user_member_id'] = $member->id;

            // Create address
            $address = MemberAddress::create($validated);

            // If set as default, unset others
            if ($request->get('is_default')) {
                $address->setAsDefault();
                $address->refresh();
            }

            return response()->json([
                'success' => true,
                'message' => 'Address created successfully',
                'data' => $address,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Member not found',
            ], 404);
        }
    }

    /**
     * Get a specific address for a member
     */
    public function show(Request $request, $memberId, $addressId): JsonResponse
    {
        try {
            $user = $request->user();

            // Verify the member belongs to this user
            $member = UserMember::where('id', $memberId)
                ->where('user_id', $user->id)
                ->firstOrFail();

            // Get the address
            $address = MemberAddress::where('id', $addressId)
                ->where('user_member_id', $member->id)
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => $address,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found',
            ], 404);
        }
    }

    /**
     * Update an address for a member
     */
    public function update(Request $request, $memberId, $addressId): JsonResponse
    {
        try {
            $user = $request->user();

            // Verify the member belongs to this user
            $member = UserMember::where('id', $memberId)
                ->where('user_id', $user->id)
                ->firstOrFail();

            // Get the address
            $address = MemberAddress::where('id', $addressId)
                ->where('user_member_id', $member->id)
                ->firstOrFail();

            // Validate input
            $validated = $request->validate([
                'label' => 'sometimes|required|string|in:Home,Office,Other',
                'apartment' => 'nullable|string|max:50',
                'floor' => 'nullable|string|max:50',
                'building_name' => 'nullable|string|max:100',
                'area' => 'nullable|string|max:100',
                'locality' => 'nullable|string|max:100',
                'city' => 'sometimes|required|string|max:50',
                'state' => 'sometimes|required|string|max:50',
                'postal_code' => 'nullable|string|max:20',
                'latitude' => 'nullable|numeric|between:-90,90',
                'longitude' => 'nullable|numeric|between:-180,180',
                'is_default' => 'nullable|boolean',
            ]);

            // Update address
            $address->update($validated);

            // If set as default, unset others
            if ($request->get('is_default')) {
                $address->setAsDefault();
                $address->refresh();
            }

            return response()->json([
                'success' => true,
                'message' => 'Address updated successfully',
                'data' => $address,
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found',
            ], 404);
        }
    }

    /**
     * Delete an address for a member
     */
    public function destroy(Request $request, $memberId, $addressId): JsonResponse
    {
        try {
            $user = $request->user();

            // Verify the member belongs to this user
            $member = UserMember::where('id', $memberId)
                ->where('user_id', $user->id)
                ->firstOrFail();

            // Get and delete the address
            $address = MemberAddress::where('id', $addressId)
                ->where('user_member_id', $member->id)
                ->firstOrFail();

            $address->delete();

            return response()->json([
                'success' => true,
                'message' => 'Address deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found',
            ], 404);
        }
    }
}
