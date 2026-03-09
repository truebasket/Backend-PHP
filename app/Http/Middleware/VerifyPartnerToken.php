<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Partner;

class VerifyPartnerToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - No token provided'
            ], 401);
        }

        $partner = Partner::where('api_token', $token)->first();

        if (!$partner) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - Invalid token'
            ], 401);
        }

        // Make partner available in request
        $request->setUserResolver(function () use ($partner) {
            return $partner;
        });

        // Also add a partner method for clarity
        $request->macro('partner', function () use ($partner) {
            return $partner;
        });

        return $next($request);
    }
}
