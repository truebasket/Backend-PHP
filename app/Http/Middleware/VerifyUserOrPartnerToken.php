<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Partner;
use Illuminate\Http\Request;
use App\Services\TokenService;
use Symfony\Component\HttpFoundation\Response;

class VerifyUserOrPartnerToken
{
    protected TokenService $tokenService;

    public function __construct(TokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - no token provided',
            ], 401);
        }

        $user = $this->tokenService->getUserByToken($token);
        if ($user) {
            $request->setUserResolver(function () use ($user) {
                return $user;
            });

            $request->attributes->set('auth_role', 'user');

            return $next($request);
        }

        $partner = Partner::where('api_token', $token)->first();
        if ($partner) {
            $request->setUserResolver(function () use ($partner) {
                return $partner;
            });

            $request->attributes->set('auth_role', 'partner');

            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unauthorized - invalid token',
        ], 401);
    }
}
