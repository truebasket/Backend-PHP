<?php

namespace App\Http\Controllers\Admin;

use App\Models\Review;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminReviewController extends Controller
{
    /**
     * GET /api/admin/reviews
     */
    public function index(Request $request)
    {
        $query = Review::with('user', 'partner');

        if ($request->has('rating')) {
            $query->where('rating', $request->rating);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $sortBy = $request->query('sort_by', 'created_at');
        $query->orderByDesc($sortBy);

        $page = (int) $request->query('page', 1);
        $reviews = $query->paginate(20, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $reviews->map(fn($r) => [
                'id' => $r->id,
                'user_name' => $r->user?->name,
                'maid_name' => $r->partner?->name,
                'rating' => $r->rating,
                'comment' => substr($r->comment ?? '', 0, 100),
                'status' => $r->status ?? 'published',
                'created_at' => $r->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $reviews->total(),
                'current_page' => $reviews->currentPage(),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/reviews/{review_id}
     */
    public function show($review_id)
    {
        $review = Review::with('user', 'partner', 'booking')->findOrFail($review_id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $review->id,
                'user' => [
                    'id' => $review->user->id,
                    'name' => $review->user->name,
                ],
                'maid' => [
                    'id' => $review->partner->id,
                    'name' => $review->partner->name,
                ],
                'booking_id' => $review->booking_id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'status' => $review->status ?? 'published',
                'created_at' => $review->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/reviews/{review_id}/approve
     */
    public function approve($review_id)
    {
        $review = Review::findOrFail($review_id);

        $review->update([
            'status' => 'published',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $review->id,
                'status' => 'published',
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/reviews/{review_id}/reject
     */
    public function reject(Request $request, $review_id)
    {
        $review = Review::findOrFail($review_id);

        $validated = $request->validate([
            'reason' => 'nullable|string',
        ]);

        $review->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['reason'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $review->id,
                'status' => 'rejected',
            ]
        ], 200);
    }
}
