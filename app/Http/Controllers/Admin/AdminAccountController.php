<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminUser;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;

class AdminAccountController extends Controller
{
    /**
     * GET /api/admin/accounts
     */
    public function index(Request $request)
    {
        $query = AdminUser::query();

        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $page = (int) $request->query('page', 1);
        $limit = (int) $request->query('limit', 20);

        $accounts = $query->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $accounts->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'email' => $a->email,
                'role' => $a->role,
                'status' => $a->status,
                'permissions' => $a->permissions,
                'last_login_at' => $a->last_login_at?->format('Y-m-d H:i:s'),
                'created_at' => $a->created_at?->format('Y-m-d H:i:s'),
            ]),
            'pagination' => [
                'total' => $accounts->total(),
                'per_page' => $accounts->perPage(),
                'current_page' => $accounts->currentPage(),
                'last_page' => $accounts->lastPage(),
            ]
        ], 200);
    }

    /**
     * POST /api/admin/accounts
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:admin_users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:Super Admin,Manager,Support,Analyst',
            'permissions' => 'nullable|array',
        ]);

        $admin = AdminUser::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'permissions' => $validated['permissions'] ?? [],
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role,
            ]
        ], 201);
    }

    /**
     * PUT /api/admin/accounts/{admin_id}
     */
    public function update(Request $request, $admin_id)
    {
        $admin = AdminUser::findOrFail($admin_id);

        $validated = $request->validate([
            'name' => 'nullable|string|max:100',
            'role' => 'nullable|in:Super Admin,Manager,Support,Analyst',
            'status' => 'nullable|in:active,inactive,suspended',
            'permissions' => 'nullable|array',
        ]);

        $admin->update(array_filter($validated));

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role,
                'status' => $admin->status,
                'permissions' => $admin->permissions,
            ]
        ], 200);
    }

    /**
     * DELETE /api/admin/accounts/{admin_id}
     */
    public function destroy(Request $request, $admin_id)
    {
        $admin = AdminUser::findOrFail($admin_id);
        $admin->delete();

        return response()->json([
            'success' => true,
            'message' => 'Admin account deleted successfully'
        ], 200);
    }
}
