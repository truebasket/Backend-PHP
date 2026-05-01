<?php
$tables = ['users', 'partners', 'admin_users'];

foreach ($tables as $table) {
    echo "=== Searching in $table table ===\n";
    
    $ch = curl_init();
    curl_setopt_array($ch, []);
    
    // Just query the database directly for John
}

echo "Checking all users:\n\n";
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8000/api/admin/auth/login',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode(['email' => 'admin@pronto.local', 'password' => 'password123']),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
]);
$loginResult = curl_exec($ch);
$loginData = json_decode($loginResult, true);
$token = $loginData['data']['api_token'] ?? null;
curl_close($ch);

// Get all users
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8000/api/admin/users?limit=100',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        "Authorization: Bearer $token"
    ],
]);
$usersResult = curl_exec($ch);
curl_close($ch);

$users = json_decode($usersResult, true);
echo "Total users: " . ($users['pagination']['total'] ?? 0) . "\n\n";

// Search for John
$found = false;
foreach ($users['data'] as $user) {
    if (stripos($user['name'] ?? '', 'john') !== false || stripos($user['email'] ?? '', 'john') !== false) {
        echo "FOUND: ID {$user['id']}, Name: {$user['name']}, Email: {$user['email']}\n";
        $found = true;
    }
}

if (!$found) {
    echo "NO USER 'JOHN' FOUND in database.\n\n";
    echo "Existing users:\n";
    foreach ($users['data'] as $user) {
        echo "- {$user['name']} ({$user['email']})\n";
    }
}
?>
