<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\TokenService;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiToken
{
    protected $tokenService;

    public function __construct(TokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Get the token from Authorization header
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - no token provided'
            ], 401);
        }

        // Get user by token
        $user = $this->tokenService->getUserByToken($token);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized - invalid token'
            ], 401);
        }

        // Attach user to request
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        // Set user in auth guard
        auth()->setUser($user);

        return $next($request);
    }
}
