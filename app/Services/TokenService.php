<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Str;
use Carbon\Carbon;

class TokenService
{
    /**
     * Generate an API token for the user
     *
     * @param User $user
     * @return array{token: string, type: string}
     */
    public function generateToken(User $user): array
    {
        // Generate a random API token
        $token = 'pronto_' . Str::random(60);
        
        // Store the token with the user
        $user->update([
            'api_token' => $token,
            'api_token_created_at' => Carbon::now(),
        ]);
        
        return [
            'token' => $token,
            'type' => 'Bearer',
        ];
    }

    /**
     * Revoke a user's API token
     *
     * @param User $user
     * @return bool
     */
    public function revokeToken(User $user): bool
    {
        return $user->update([
            'api_token' => null,
            'api_token_created_at' => null,
        ]);
    }

    /**
     * Get user by API token
     *
     * @param string $token
     * @return User|null
     */
    public function getUserByToken(string $token): ?User
    {
        return User::where('api_token', $token)->first();
    }
}
