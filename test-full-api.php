<?php
// Test 1: Login
echo "=== TEST 1: Admin Login ===\n";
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
echo "Response: " . json_encode($loginData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n\n";

if ($loginStatus != 200) {
    echo "Login failed. Exiting.\n";
    exit(1);
}

$token = $loginData['data']['api_token'] ?? null;
if (!$token) {
    echo "No token returned. Exiting.\n";
    exit(1);
}

echo "Token obtained: " . substr($token, 0, 20) . "...\n\n";

// Test 2: Get Users List
echo "=== TEST 2: Get Users List ===\n";
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8000/api/admin/users?page=1&limit=5&sort_by=created_at&status=active',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        "Authorization: Bearer $token"
    ],
]);
$usersResult = curl_exec($ch);
$usersStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Status: $usersStatus\n";
echo "Response:\n" . json_encode(json_decode($usersResult, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
?>
