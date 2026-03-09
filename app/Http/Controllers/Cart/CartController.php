<?php

namespace App\Http\Controllers\Cart;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Models\Cart;
use App\Models\Service;
use Illuminate\Support\Facades\Log;

class CartController extends Controller
{
    /**
     * Get all cart items for user
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = $request->user();
            
            $cartItems = Cart::where('user_id', $user->id)
                ->with('service')
                ->get();

            // Calculate totals
            $subtotal = $cartItems->sum(function($item) {
                return $item->price * $item->quantity;
            });
            
            $gst = $subtotal * 0.18; // 18% GST
            $total = $subtotal + $gst;

            $formattedItems = $cartItems->map(function($item) {
                return [
                    'id' => $item->id,
                    'service_id' => $item->service_id,
                    'service_name' => $item->service->name ?? 'Service',
                    'quantity' => $item->quantity,
                    'duration' => $item->duration,
                    'unit_price' => $item->price,
                    'total_price' => $item->price * $item->quantity
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'items' => $formattedItems,
                    'summary' => [
                        'total_items' => $cartItems->count(),
                        'subtotal' => round($subtotal, 2),
                        'gst' => round($gst, 2),
                        'total' => round($total, 2)
                    ]
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get cart error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving cart'
            ], 500);
        }
    }

    /**
     * Add service to cart
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function add(Request $request)
    {
        try {
            $validated = $request->validate([
                'service_id' => 'required|exists:services,id',
                'quantity' => 'required|integer|min:1',
                'duration' => 'nullable|string|max:20'
            ]);

            $user = $request->user();
            $service = Service::find($validated['service_id']);

            if (!$service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found'
                ], 404);
            }

            // Check if item already exists
            $existingItem = Cart::where('user_id', $user->id)
                ->where('service_id', $validated['service_id'])
                ->where('duration', $validated['duration'] ?? null)
                ->first();

            if ($existingItem) {
                // Update quantity if item exists
                $existingItem->update([
                    'quantity' => $existingItem->quantity + $validated['quantity']
                ]);
                $cartItem = $existingItem;
            } else {
                // Create new cart item
                $cartItem = Cart::create([
                    'user_id' => $user->id,
                    'service_id' => $validated['service_id'],
                    'quantity' => $validated['quantity'],
                    'duration' => $validated['duration'] ?? null,
                    'price' => $service->price ?? 0
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Service added to cart successfully',
                'data' => [
                    'id' => $cartItem->id,
                    'service_id' => $cartItem->service_id,
                    'service_name' => $service->name,
                    'quantity' => $cartItem->quantity,
                    'duration' => $cartItem->duration,
                    'unit_price' => $cartItem->price,
                    'total_price' => $cartItem->price * $cartItem->quantity
                ]
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Add to cart error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error adding service to cart'
            ], 500);
        }
    }

    /**
     * Update cart item quantity
     * 
     * @param Request $request
     * @param int $cartItemId
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $cartItemId)
    {
        try {
            $validated = $request->validate([
                'quantity' => 'required|integer|min:1'
            ]);

            $user = $request->user();

            $cartItem = Cart::where('id', $cartItemId)
                ->where('user_id', $user->id)
                ->first();

            if (!$cartItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cart item not found'
                ], 404);
            }

            $cartItem->update([
                'quantity' => $validated['quantity']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cart item updated successfully',
                'data' => [
                    'id' => $cartItem->id,
                    'service_id' => $cartItem->service_id,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $cartItem->price,
                    'total_price' => $cartItem->price * $cartItem->quantity
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update cart error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating cart'
            ], 500);
        }
    }

    /**
     * Remove item from cart
     * 
     * @param Request $request
     * @param int $cartItemId
     * @return \Illuminate\Http\JsonResponse
     */
    public function remove(Request $request, $cartItemId)
    {
        try {
            $user = $request->user();

            $cartItem = Cart::where('id', $cartItemId)
                ->where('user_id', $user->id)
                ->first();

            if (!$cartItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cart item not found'
                ], 404);
            }

            $cartItem->delete();

            return response()->json([
                'success' => true,
                'message' => 'Item removed from cart successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Remove from cart error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error removing item from cart'
            ], 500);
        }
    }

    /**
     * Clear entire cart
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clear(Request $request)
    {
        try {
            $user = $request->user();

            Cart::where('user_id', $user->id)->delete();

            return response()->json([
                'success' => true,
                'message' => 'Cart cleared successfully'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Clear cart error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error clearing cart'
            ], 500);
        }
    }
}
