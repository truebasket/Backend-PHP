<?php
echo "=== Testing Admin Notifications API ===\n\n";

// Step 1: Admin Login
echo "Step 1: Admin Login...\n";
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8000/api/admin/auth/login',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(['email' => 'admin@pronto.local', 'password' => 'password123']),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
]);
$loginResult = curl_exec($ch);
$loginStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Status: $loginStatus\n";
$loginData = json_decode($loginResult, true);
echo json_encode($loginData, JSON_PRETTY_PRINT) . "\n\n";

if ($loginStatus != 200) {
    echo "Login failed!\n";
    exit(1);
}

$token = $loginData['data']['api_token'] ?? null;
if (!$token) {
    echo "No token!\n";
    exit(1);
}

echo "✅ Token: " . substr($token, 0, 30) . "...\n\n";

// Step 2: Get Notifications
echo "Step 2: Get Notifications...\n";
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8000/api/admin/notifications',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        "Authorization: Bearer $token"
    ],
]);
$notifResult = curl_exec($ch);
$notifStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$notifError = curl_error($ch);
curl_close($ch);

echo "Status: $notifStatus\n";
if ($notifError) {
    echo "Error: $notifError\n";
}
echo "Response:\n" . json_encode(json_decode($notifResult, true), JSON_PRETTY_PRINT) . "\n";

if ($notifStatus == 500) {
    echo "\n❌ 500 ERROR! Check Laravel logs.\n";
}
?>
