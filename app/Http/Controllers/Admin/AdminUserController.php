<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Booking;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminUserController extends Controller
{
    /**
     * GET /api/admin/users
     */
    public function index(Request $request)
    {
        try {
            $query = User::query();

            // Search filter
            if ($request->has('search') && !empty($request->search)) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%$search%")
                      ->orWhere('phone', 'like', "%$search%")
                      ->orWhere('email', 'like', "%$search%");
                });
            }

            // Status filter - removed since users table doesn't have is_active column
            // if ($request->has('status')) {
            //     $isActive = $request->status === 'active' ? 1 : 0;
            //     $query->where('is_active', $isActive);
            // }

            // Safe sorting - only allow whitelisted columns
            $allowedSortColumns = ['id', 'name', 'email', 'phone', 'created_at', 'updated_at'];
            $sortBy = in_array($request->query('sort_by'), $allowedSortColumns) 
                ? $request->query('sort_by') 
                : 'created_at';
            $sortDirection = $request->query('sort_direction', 'desc') === 'asc' ? 'asc' : 'desc';
            
            $query->orderBy($sortBy, $sortDirection);

            // Pagination
            $page = max(1, (int) $request->query('page', 1));
            $limit = min(100, max(1, (int) $request->query('limit', 20)));
            $users = $query->paginate($limit, ['*'], 'page', $page);

            return response()->json([
                'success' => true,
                'data' => $users->map(fn($u) => [
                    'id' => $u->id,
                    'name' => $u->name ?? 'N/A',
                    'email' => $u->email,
                    'total_bookings' => 0,
                    'status' => 'active',
                    'created_at' => $u->created_at?->format('Y-m-d H:i:s'),
                ]),
                'pagination' => [
                    'total' => $users->total(),
                    'per_page' => $users->perPage(),
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching users',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * GET /api/admin/users/{user_id}
     */
    public function show($user_id)
    {
        $user = User::with('addresses', 'bookings')->findOrFail($user_id);

        $totalSpent = Booking::where('user_id', $user_id)
            ->where('payment_status', 'paid')
            ->sum('total');

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email,
                'gender' => $user->gender ?? null,
                'photo_url' => $user->photo_url,
                'total_bookings' => $user->bookings?->count() ?? 0,
                'total_spent' => round($totalSpent, 2),
                'status' => $user->is_active ? 'active' : 'blocked',
                'addresses_count' => $user->addresses?->count() ?? 0,
                'created_at' => $user->created_at?->format('Y-m-d H:i:s'),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/users/{user_id}/bookings
     */
    public function bookings(Request $request, $user_id)
    {
        $query = Booking::where('user_id', $user_id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $bookings = $query->orderByDesc('created_at')
            ->paginate(20, ['*'], 'page', (int) $request->query('page', 1));

        return response()->json([
            'success' => true,
            'data' => $bookings->map(fn($b) => [
                'id' => $b->id,
                'booking_type' => $b->booking_type,
                'status' => $b->status,
                'total' => round($b->total, 2),
                'scheduled_date' => $b->scheduled_date?->format('Y-m-d'),
                'created_at' => $b->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $bookings->total(),
                'current_page' => $bookings->currentPage(),
            ]
        ], 200);
    }

    /**
     * GET /api/admin/users/{user_id}/payments
     */
    public function payments($user_id)
    {
        $payments = Booking::where('user_id', $user_id)
            ->where('status', 'completed')
            ->orderByDesc('service_completed_at')
            ->get(['id', 'total', 'payment_method', 'payment_status', 'service_completed_at']);

        return response()->json([
            'success' => true,
            'data' => $payments->map(fn($p) => [
                'booking_id' => $p->id,
                'amount' => round($p->total, 2),
                'payment_method' => $p->payment_method,
                'status' => $p->payment_status,
                'date' => $p->service_completed_at?->format('Y-m-d H:i:s'),
            ])
        ], 200);
    }

    /**
     * PUT /api/admin/users/{user_id}/toggle-block
     */
    public function toggleBlock(Request $request, $user_id)
    {
        $user = User::findOrFail($user_id);

        $blocked = $request->input('blocked', true);
        $user->update(['is_active' => !$blocked]);

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->id,
                'status' => $blocked ? 'blocked' : 'active',
            ]
        ], 200);
    }

    /**
     * DELETE /api/admin/users/{user_id}
     */
    public function destroy($user_id)
    {
        $user = User::findOrFail($user_id);
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ], 200);
    }
}
