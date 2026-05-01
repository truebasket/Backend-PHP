<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\AdminUser;

class AdminTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - no token provided'
            ], 401);
        }

        $admin = AdminUser::where('api_token', $token)
            ->where('status', 'active')
            ->first();

        if (!$admin) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - invalid or expired token'
            ], 401);
        }

        // Set admin in request macro
        $request->setUserResolver(function () use ($admin) {
            return $admin;
        });

        // Helper method to get admin from request
        if (!$request->hasMacro('admin')) {
            $request->macro('admin', function () use ($admin) {
                return $admin;
            });
        }

        return $next($request);
    }
}
