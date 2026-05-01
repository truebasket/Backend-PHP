<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get user 6's API token
$user = \App\Models\User::find(6);

echo "User ID: {$user->id}\n";
echo "User Name: {$user->name}\n";
echo "API Token: " . ($user->api_token ? substr($user->api_token, 0, 20) . '...' : 'NO TOKEN') . "\n\n";

if (!$user->api_token) {
    echo "ERROR: User has no API token! Generating one...\n";
    $user->api_token = \Illuminate\Support\Str::random(80);
    $user->api_token_created_at = now();
    $user->save();
    echo "Generated token: " . substr($user->api_token, 0, 20) . "...\n\n";
}

$token = $user->api_token;

// Now make HTTP request using cURL
$url = 'http://127.0.0.1:8000/api/user/members/5/addresses';

echo "Testing: " . $url . "\n";
echo "Method: GET\n";
echo "Header: Authorization: Bearer {$token}\n\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json',
    'Accept: application/json',
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

if ($error) {
    echo "cURL Error: " . $error . "\n";
} else {
    echo "=== RESPONSE ===\n";
    echo "HTTP Code: " . $http_code . "\n";
    echo "Response:\n";
    echo $response . "\n";
    
    // Try to decode as JSON
    $decoded = json_decode($response, true);
    if ($decoded) {
        echo "\nDecoded:\n";
        print_r($decoded);
    }
}

curl_close($ch);
?>
