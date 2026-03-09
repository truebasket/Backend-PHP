#!/usr/bin/env php
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Test complete flow
$phone = "1234567890";
$pin = "1234";

echo "=== Firebase OTP Authentication Test ===\n\n";

// Step 1: Request OTP
echo "1. Requesting OTP for phone: $phone\n";
$user = \App\Models\User::where('phone', $phone)->first();
if ($user) {
    $user->delete();
    echo "   Deleted existing user\n";
}

$otp = rand(100000, 999999);
$newUser = \App\Models\User::create([
    'phone' => $phone,
    'name' => 'Test User',
    'otp' => $otp,
    'otp_expires_at' => now()->addMinutes(10),
]);
echo "   ✓ OTP Created: $otp\n";
echo "   ✓ User ID: {$newUser->id}\n";
echo "   ✓ Stored Phone: {$newUser->phone}\n";
echo "   ✓ Stored OTP: {$newUser->otp}\n";

// Step 2: Verify OTP
echo "\n2. Verifying OTP...\n";
$userCheck = \App\Models\User::where('phone', $phone)->first();
echo "   ✓ Found user: {$userCheck->id}\n";
echo "   ✓ User phone: {$userCheck->phone}\n";
echo "   ✓ User OTP: {$userCheck->otp}\n";
echo "   ✓ OTP expires at: {$userCheck->otp_expires_at}\n";
echo "   ✓ Is not expired: " . (!now()->isAfter($userCheck->otp_expires_at) ? 'YES' : 'NO') . "\n";
echo "   ✓ OTP matches: " . ($userCheck->otp == $otp ? 'YES' : 'NO') . "\n";

if ($userCheck->otp == $otp && !now()->isAfter($userCheck->otp_expires_at)) {
    echo "\n✓ OTP Verification would succeed!\n";
    $token = $userCheck->createToken('api_token')->plainTextToken;
    echo "✓ API Token created: " . substr($token, 0, 20) . "...\n";
} else {
    echo "\n✗ OTP Verification would fail!\n";
}
