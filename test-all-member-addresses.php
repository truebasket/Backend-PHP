<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get user 6 and token
$user = \App\Models\User::find(6);
$token = $user->api_token;

$base_url = 'http://127.0.0.1:8000/api/user/members/5/addresses';
$member_id = 5;
$address_id = null;

function make_request($method, $url, $token, $data = null) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
        'Accept: application/json',
    ]);
    
    if ($data) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'status' => $http_code,
        'body' => json_decode($response, true),
    ];
}

echo "════════════════════════════════════════════════════\n";
echo "TESTING ALL 5 MEMBER ADDRESS ENDPOINTS\n";
echo "════════════════════════════════════════════════════\n\n";

// 1. GET - List all addresses
echo "1️⃣  GET /api/user/members/5/addresses (LIST)\n";
$result = make_request('GET', $base_url, $token);
echo "Status: {$result['status']}\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// 2. POST - Create address
echo "2️⃣  POST /api/user/members/5/addresses (CREATE)\n";
$create_data = [
    'label' => 'Home',
    'apartment' => '123',
    'floor' => '2nd',
    'building_name' => 'Sunshine Complex',
    'area' => 'Sector 5',
    'locality' => 'Main Road',
    'city' => 'Bangalore',
    'state' => 'Karnataka',
    'postal_code' => '560001',
    'latitude' => 12.9716,
    'longitude' => 77.5946,
    'is_default' => true,
];
$result = make_request('POST', $base_url, $token, $create_data);
echo "Status: {$result['status']}\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n";
$address_id = $result['body']['data']['id'] ?? null;
echo "Created Address ID: $address_id\n\n";

if (!$address_id) {
    echo "❌ Failed to create address. Stopping tests.\n";
    exit;
}

// 3. GET - Show specific address
echo "3️⃣  GET /api/user/members/5/addresses/$address_id (SHOW)\n";
$result = make_request('GET', "$base_url/$address_id", $token);
echo "Status: {$result['status']}\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// 4. PUT - Update address
echo "4️⃣  PUT /api/user/members/5/addresses/$address_id (UPDATE)\n";
$update_data = [
    'label' => 'Office',
    'apartment' => '456',
    'floor' => '3rd',
];
$result = make_request('PUT', "$base_url/$address_id", $token, $update_data);
echo "Status: {$result['status']}\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

// 5. DELETE - Delete address
echo "5️⃣  DELETE /api/user/members/5/addresses/$address_id (DELETE)\n";
$result = make_request('DELETE', "$base_url/$address_id", $token);
echo "Status: {$result['status']}\n";
echo "Response: " . json_encode($result['body'], JSON_PRETTY_PRINT) . "\n\n";

echo "════════════════════════════════════════════════════\n";
echo "✅ ALL TESTS COMPLETED\n";
echo "════════════════════════════════════════════════════\n";
?>
