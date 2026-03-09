<?php
require 'bootstrap/app.php';

$app = require_once('bootstrap/app.php');
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

use App\Models\User;
use App\Services\FirebaseSmsService;
use App\Services\TokenService;

echo "=== Testing OTP Authentication Flow ===\n\n";

try {
    // 1. Login - Generate OTP
    echo "1. Testing Login (OTP Generation)...\n";
    $phone = '9999888877';
    $otp = rand(100000, 999999);
    
    $user = User::where('phone', $phone)->first();
    if (!$user) {
        $user = User::create(['phone' => $phone, 'name' => 'Test User']);
        echo "   ✓ User created: {$user->id}\n";
    }
    
    $user->update(['otp' => $otp, 'otp_expires_at' => now()->addMinutes(10)]);
    echo "   ✓ OTP generated: {$otp}\n";
    echo "   ✓ OTP stored in database\n";

    // 2. Verify OTP
    echo "\n2. Testing OTP Verification...\n";
    $storedUser = User::where('phone', $phone)->first();
    
    if (!$storedUser) {
        throw new Exception("User not found");
    }
    
    if ($storedUser->otp != $otp) {
        throw new Exception("OTP mismatch");
    }
    
    if (now()->isAfter($storedUser->otp_expires_at)) {
        throw new Exception("OTP expired");
    }
    
    echo "   ✓ OTP verified successfully\n";
    
    // 3. Generate API Token
    echo "\n3. Testing API Token Generation...\n";
    $tokenService = app()->make(TokenService::class);
    $tokenData = $tokenService->generateToken($storedUser);
    
    echo "   ✓ Token generated: " . substr($tokenData['token'], 0, 20) . "...\n";
    echo "   ✓ Token type: {$tokenData['type']}\n";
    
    // 4. Verify Token
    echo "\n4. Testing Token Verification...\n";
    $userByToken = $tokenService->getUserByToken($tokenData['token']);
    
    if (!$userByToken) {
        throw new Exception("Token verification failed");
    }
    
    echo "   ✓ Token is valid\n";
    echo "   ✓ User retrieved: {$userByToken->name} ({$userByToken->phone})\n";
    
    // 5. Logout
    echo "\n5. Testing Logout (Token Revocation)...\n";
    $tokenService->revokeToken($userByToken);
    
    $userAfterLogout = $tokenService->getUserByToken($tokenData['token']);
    if ($userAfterLogout) {
        throw new Exception("Token still valid after logout");
    }
    
    echo "   ✓ Token revoked successfully\n";
    
    echo "\n✓ All tests passed!\n";
    
} catch (\Exception $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
