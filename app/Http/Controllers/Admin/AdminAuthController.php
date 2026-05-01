<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminUser;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    /**
     * POST /api/admin/auth/login
     */
    public function login(Request $request)
    {
        try {
            $validated = $request->validate([
                'email' => 'required|email',
                'password' => 'required|string|min:6',
            ]);

            $admin = AdminUser::where('email', $validated['email'])->first();

            if (!$admin || !Hash::check($validated['password'], $admin->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email or password'
                ], 401);
            }

            if ($admin->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin account is not active'
                ], 403);
            }

            // Generate token
            $apiToken = 'admin_' . Str::random(60);
            $admin->update([
                'api_token' => $apiToken,
                'api_token_created_at' => now(),
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'admin_id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role,
                    'api_token' => $apiToken,
                    'permissions' => $admin->permissions,
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * POST /api/admin/auth/logout
     */
    public function logout(Request $request)
    {
        $admin = $request->admin();

        $admin->update([
            'api_token' => null,
            'api_token_created_at' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ], 200);
    }
}
