<?php
// Test admin login and list users

// Step 1: Login
$loginData = [
    'email' => 'admin@pronto.local',
    'password' => 'password123'
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost:8000/api/admin/auth/login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$loginResponse = curl_exec($ch);
$loginStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "=== LOGIN RESPONSE ===\n";
echo "Status: $loginStatus\n";
$loginData = json_decode($loginResponse, true);
echo json_encode($loginData, JSON_PRETTY_PRINT) . "\n\n";

if ($loginStatus !== 200) {
    echo "Login failed!\n";
    exit;
}

$token = $loginData['data']['api_token'] ?? null;
if (!$token) {
    echo "No token in response!\n";
    exit;
}

echo "Token: $token\n\n";

// Step 2: Get users
echo "=== LIST USERS RESPONSE ===\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost:8000/api/admin/users?page=1&limit=5&sort_by=created_at');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    "Authorization: Bearer $token"
]);

$usersResponse = curl_exec($ch);
$usersStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$usersError = curl_error($ch);
curl_close($ch);

echo "Status: $usersStatus\n";
if ($usersError) {
    echo "Error: $usersError\n";
}
echo $usersResponse . "\n\n";

// Show user table contents
echo "=== DATABASE: Users Table ===\n";
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/bootstrap/app.php';

$users = DB::table('users')->select('id', 'name', 'email', 'phone', 'is_active')->get();
echo json_encode($users, JSON_PRETTY_PRINT) . "\n";
?>
