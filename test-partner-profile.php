<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\Partner;

$partner = Partner::whereNotNull('api_token')->first();
if (!$partner) {
    echo "No partner with api_token found. Create one via partner auth verify-otp first.\n";
    exit(1);
}
$token = $partner->api_token;

$url = 'http://127.0.0.1:8000/api/partner/profile';

echo "Using partner id={$partner->id}, token=" . substr($token,0,20) . "...\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Accept: application/json',
    'Content-Type: application/json'
]);
$response = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if (curl_errno($ch)) {
    echo "cURL error: " . curl_error($ch) . "\n";
}
curl_close($ch);

echo "HTTP Code: $code\n";
echo "Response:\n";
echo $response . "\n";

?>