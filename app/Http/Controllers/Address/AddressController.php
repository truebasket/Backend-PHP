<?php

namespace App\Http\Controllers\Address;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Models\Address;
use Illuminate\Support\Facades\Log;

class AddressController extends Controller
{
    /**
     * Get all saved addresses for user
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            $addresses = Address::where('user_id', $user->id)->get();

            return response()->json([
                'success' => true,
                'data' => $addresses
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get addresses error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving addresses'
            ], 500);
        }
    }

    /**
     * Add new address
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'label' => 'required|string|max:50',
                'area' => 'nullable|string|max:100',
                'locality' => 'nullable|string|max:100',
                'city' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'postal_code' => 'nullable|string|max:20',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'address' => 'nullable|string|max:500',
                'apartment' => 'nullable|string|max:100',
                'floor' => 'nullable|string|max:50',
                'building_name' => 'nullable|string|max:100',
                'is_default' => 'nullable|boolean',
            ]);

            $user = $request->user();
            $validated['user_id'] = $user->id;

            // If marking as default, unmark others
            if ($validated['is_default'] ?? false) {
                Address::where('user_id', $user->id)->update(['is_default' => false]);
            }

            $address = Address::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Address added successfully',
                'data' => $address
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Add address error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error adding address'
            ], 500);
        }
    }

    /**
     * Get single address
     */
    public function show(Request $request, $addressId)
    {
        try {
            $user = $request->user();
            $address = Address::where('user_id', $user->id)->findOrFail($addressId);

            return response()->json([
                'success' => true,
                'data' => $address
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Get address error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving address'
            ], 500);
        }
    }

    /**
     * Update address
     */
    public function update(Request $request, $addressId)
    {
        try {
            $user = $request->user();
            $address = Address::where('user_id', $user->id)->findOrFail($addressId);

            $validated = $request->validate([
                'label' => 'nullable|string|max:50',
                'area' => 'nullable|string|max:100',
                'locality' => 'nullable|string|max:100',
                'city' => 'nullable|string|max:100',
                'state' => 'nullable|string|max:100',
                'postal_code' => 'nullable|string|max:20',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'address' => 'nullable|string|max:500',
                'apartment' => 'nullable|string|max:100',
                'floor' => 'nullable|string|max:50',
                'building_name' => 'nullable|string|max:100',
                'is_default' => 'nullable|boolean',
            ]);

            // If marking as default, unmark others
            if ($validated['is_default'] ?? false) {
                Address::where('user_id', $user->id)->where('id', '!=', $addressId)->update(['is_default' => false]);
            }

            $address->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Address updated successfully',
                'data' => $address
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found'
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update address error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating address'
            ], 500);
        }
    }

    /**
     * Delete address
     */
    public function destroy(Request $request, $addressId)
    {
        try {
            $user = $request->user();
            $address = Address::where('user_id', $user->id)->findOrFail($addressId);
            $address->delete();

            return response()->json([
                'success' => true,
                'message' => 'Address deleted successfully'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Delete address error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error deleting address'
            ], 500);
        }
    }
}
