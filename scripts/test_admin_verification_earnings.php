<?php

declare(strict_types=1);

use App\Models\AdminUser;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

/** @var Kernel $kernel */
$kernel = $app->make(Kernel::class);
$app->make('Illuminate\\Contracts\\Console\\Kernel')->bootstrap();

$token = 'admin_test_token_123';

$admin = AdminUser::updateOrCreate(
    ['email' => 'apitest_admin@pronto.local'],
    [
        'name' => 'API Test Admin',
        'password' => bcrypt('password123'),
        'role' => 'Super Admin',
        'permissions' => ['*'],
        'status' => 'active',
        'api_token' => $token,
        'api_token_created_at' => now(),
    ]
);

$partner = Partner::updateOrCreate(
    ['phone' => '9000000001'],
    [
        'name' => 'Partner Test',
        'is_active' => true,
        'is_verified' => false,
        'is_professional_complete' => true,
        'profile_submitted' => true,
        'profile_submitted_at' => now(),
        'id_proof_path' => 'profile_documents/partners/id_proof/test.jpg',
        'id_proof_url' => 'http://127.0.0.1:8010/storage/profile_documents/partners/id_proof/test.jpg',
        'id_proof_type' => 'aadhar',
        'other_proof_path' => 'profile_documents/partners/other_proof/test.pdf',
        'other_proof_url' => 'http://127.0.0.1:8010/storage/profile_documents/partners/other_proof/test.pdf',
        'other_proof_type' => 'utility_bill',
    ]
);

$user = User::firstOrCreate(
    ['email' => 'apitest_user@pronto.local'],
    ['name' => 'API Test User', 'password' => bcrypt('password123')]
);

$addressId = DB::table('addresses')->where('user_id', $user->id)->value('id');
if (!$addressId) {
    $addressId = DB::table('addresses')->insertGetId([
        'user_id' => $user->id,
        'label' => 'Home',
        'city' => 'Mumbai',
        'address' => 'Test Address',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

DB::table('bookings')->updateOrInsert(
    [
        'user_id' => $user->id,
        'address_id' => $addressId,
        'partner_id' => $partner->id,
        'booking_type' => 'scheduled',
        'scheduled_date' => now()->toDateString(),
        'time_slot' => '10:00-11:00',
    ],
    [
        'status' => 'completed',
        'subtotal' => 500,
        'gst' => 90,
        'total' => 590,
        'payment_method' => 'upi',
        'payment_status' => 'paid',
        'service_completed_at' => now(),
        'updated_at' => now(),
        'created_at' => now(),
    ]
);

/**
 * @return array{status:int,json:array|null,raw:string}
 */
function callApi(Kernel $kernel, string $method, string $uri, string $token, array $query = [], ?array $json = null): array
{
    $server = [
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        'HTTP_ACCEPT' => 'application/json',
    ];

    $content = null;
    if ($json !== null) {
        $server['CONTENT_TYPE'] = 'application/json';
        $content = json_encode($json, JSON_UNESCAPED_UNICODE);
    }

    $request = Request::create($uri, $method, $query, [], [], $server, $content);
    $response = $kernel->handle($request);

    $raw = (string) $response->getContent();
    $decoded = json_decode($raw, true);

    return [
        'status' => $response->getStatusCode(),
        'json' => is_array($decoded) ? $decoded : null,
        'raw' => $raw,
    ];
}

$tests = [
    ['name' => 'Verification Queue', 'method' => 'GET', 'uri' => '/api/admin/maids/verifications', 'query' => ['status' => 'pending']],
    ['name' => 'Verification Details', 'method' => 'GET', 'uri' => '/api/admin/maids/' . $partner->id . '/verification', 'query' => []],
    [
        'name' => 'Verify Documents',
        'method' => 'PUT',
        'uri' => '/api/admin/maids/' . $partner->id . '/verify-documents',
        'query' => [],
        'json' => ['document_type' => 'all', 'verified' => true, 'notes' => 'Approved from local smoke test'],
    ],
    ['name' => 'All Partner Earnings', 'method' => 'GET', 'uri' => '/api/admin/maids/earnings', 'query' => ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()]],
    ['name' => 'Single Partner Earnings', 'method' => 'GET', 'uri' => '/api/admin/maids/' . $partner->id . '/earnings', 'query' => ['date_from' => now()->startOfMonth()->toDateString(), 'date_to' => now()->toDateString()]],
];

$allPassed = true;
$results = [];

foreach ($tests as $test) {
    $result = callApi(
        $kernel,
        $test['method'],
        $test['uri'],
        $token,
        $test['query'] ?? [],
        $test['json'] ?? null
    );

    $ok = $result['status'] >= 200 && $result['status'] < 300;
    if (!$ok) {
        $allPassed = false;
    }

    $results[] = [
        'name' => $test['name'],
        'status' => $result['status'],
        'success' => $result['json']['success'] ?? null,
        'passed' => $ok,
    ];
}

echo json_encode([
    'all_passed' => $allPassed,
    'admin_id' => $admin->id,
    'partner_id' => $partner->id,
    'token' => $token,
    'results' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;

exit($allPassed ? 0 : 1);
