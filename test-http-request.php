<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get a valid user token
$user = \App\Models\User::find(6);

// Create a personal access token
$token = $user->createToken('test')->plainTextToken;

echo "Bearer Token: " . $token . "\n\n";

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
curl_setopt($ch, CURLOPT_VERBOSE, true);

$output = fopen('php://temp', 'w+');
curl_setopt($ch, CURLOPT_STDERR, $output);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

echo "=== RESPONSE ===\n";
echo "HTTP Code: " . $http_code . "\n";
echo "Response Body:\n";
echo $response . "\n";

curl_close($ch);
?>
