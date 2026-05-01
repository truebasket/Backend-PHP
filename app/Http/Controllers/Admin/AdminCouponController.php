<?php

namespace App\Http\Controllers\Admin;

use App\Models\Coupon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminCouponController extends Controller
{
    /**
     * GET /api/admin/coupons
     */
    public function index(Request $request)
    {
        $query = Coupon::query();

        if ($request->has('status')) {
            $active = $request->status === 'active';
            $query->where('is_active', $active);
        }

        if ($request->has('search')) {
            $query->where('code', 'like', '%' . $request->search . '%');
        }

        $sortBy = $request->query('sort_by', 'created_at');
        $query->orderByDesc($sortBy);

        $page = (int) $request->query('page', 1);
        $coupons = $query->paginate(20, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $coupons->map(fn($c) => [
                'id' => $c->id,
                'code' => $c->code,
                'title' => $c->title,
                'subtitle' => $c->subtitle,
                'discount_type' => $c->discount_type,
                'discount_value' => $c->discount_value,
                'usage_count' => $c->usage_count ?? 0,
                'usage_limit' => $c->usage_limit,
                'status' => $c->is_active ? 'active' : 'inactive',
                'expires_at' => $c->expires_at?->format('Y-m-d'),
            ]),
            'pagination' => [
                'total' => $coupons->total(),
                'current_page' => $coupons->currentPage(),
            ]
        ], 200);
    }

    /**
     * POST /api/admin/coupons
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|unique:coupons,code',
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'discount_type' => 'required|in:percentage,flat,fixed',
            'discount_value' => 'required|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'max_usage' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
            'valid_till' => 'nullable|date_format:Y-m-d',
            'first_time_only' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'terms' => 'nullable|array',
            'description' => 'nullable|string',
        ]);

        $discountType = $validated['discount_type'] === 'fixed' ? 'flat' : $validated['discount_type'];
        $expiresAt = $validated['expires_at'] ?? $validated['valid_till'] ?? null;
        $usageLimit = $validated['usage_limit'] ?? $validated['max_usage'] ?? null;

        $coupon = Coupon::create([
            'code' => strtoupper($validated['code']),
            'title' => $validated['title'] ?? strtoupper($validated['code']),
            'subtitle' => $validated['subtitle'] ?? ($validated['description'] ?? null),
            'discount_type' => $discountType,
            'discount_value' => $validated['discount_value'],
            'max_discount' => $validated['max_discount'] ?? null,
            'min_order_amount' => (int) ($validated['min_order_amount'] ?? 0),
            'usage_limit' => $usageLimit,
            'expires_at' => $expiresAt,
            'first_time_only' => (bool) ($validated['first_time_only'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'terms' => $validated['terms'] ?? null,
            'usage_count' => 0,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $coupon->id,
                'code' => $coupon->code,
            ]
        ], 201);
    }

    /**
     * GET /api/admin/coupons/{coupon_id}
     */
    public function show($coupon_id)
    {
        $coupon = Coupon::findOrFail($coupon_id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'discount_type' => $coupon->discount_type,
                'discount_value' => $coupon->discount_value,
                'title' => $coupon->title,
                'subtitle' => $coupon->subtitle,
                'usage_count' => $coupon->usage_count ?? 0,
                'usage_limit' => $coupon->usage_limit,
                'expires_at' => $coupon->expires_at?->format('Y-m-d'),
                'status' => $coupon->is_active ? 'active' : 'inactive',
                'created_at' => $coupon->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/coupons/{coupon_id}
     */
    public function update(Request $request, $coupon_id)
    {
        $coupon = Coupon::findOrFail($coupon_id);

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'discount_type' => 'nullable|in:percentage,flat,fixed',
            'discount_value' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:0',
            'max_usage' => 'nullable|integer|min:0',
            'expires_at' => 'nullable|date',
            'valid_till' => 'nullable|date_format:Y-m-d',
            'first_time_only' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'terms' => 'nullable|array',
            'description' => 'nullable|string',
        ]);

        $discountType = isset($validated['discount_type'])
            ? ($validated['discount_type'] === 'fixed' ? 'flat' : $validated['discount_type'])
            : null;
        $expiresAt = $validated['expires_at'] ?? $validated['valid_till'] ?? null;
        $usageLimit = $validated['usage_limit'] ?? $validated['max_usage'] ?? null;

        $coupon->update(array_filter([
            'title' => $validated['title'] ?? null,
            'subtitle' => $validated['subtitle'] ?? ($validated['description'] ?? null),
            'discount_type' => $discountType,
            'discount_value' => $validated['discount_value'] ?? null,
            'max_discount' => $validated['max_discount'] ?? null,
            'min_order_amount' => isset($validated['min_order_amount']) ? (int) $validated['min_order_amount'] : null,
            'usage_limit' => $usageLimit,
            'expires_at' => $expiresAt,
            'first_time_only' => $validated['first_time_only'] ?? null,
            'is_active' => $validated['is_active'] ?? null,
            'terms' => $validated['terms'] ?? null,
        ], fn($v) => $v !== null));

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $coupon->id,
                'code' => $coupon->code,
            ]
        ], 200);
    }

    /**
     * DELETE /api/admin/coupons/{coupon_id}
     */
    public function destroy($coupon_id)
    {
        $coupon = Coupon::findOrFail($coupon_id);
        $coupon->delete();

        return response()->json([
            'success' => true,
            'message' => 'Coupon deleted successfully'
        ], 200);
    }
}
