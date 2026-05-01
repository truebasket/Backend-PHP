<?php
/**
 * Member Addresses API Testing Script
 * Run: php test-member-addresses.php
 */

$BASE_URL = "http://localhost:8000/api";

// Test Configuration
$tests = [];
$passed = 0;
$failed = 0;

// First, login to get token
echo "=== Testing Member Addresses API ===\n\n";
echo "Step 1: Authenticating...\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$BASE_URL/auth/login");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'phone' => '+919876543210'
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$result = json_decode($response, true);

if ($result && isset($result['data']['token'])) {
    $token = $result['data']['token'];
    echo "✓ Login successful. Token: " . substr($token, 0, 20) . "...\n\n";
} else {
    echo "✗ Login failed\n";
    echo "Response: $response\n";
    exit(1);
}

// Get first member ID
echo "Step 2: Getting members...\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $token",
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$result = json_decode($response, true);

$member_id = null;
if ($result && isset($result['data']) && count($result['data']) > 0) {
    $member_id = $result['data'][0]['id'];
    echo "✓ Found member ID: $member_id\n\n";
} else {
    echo "✗ No members found. Creating one first...\n";
    // Create a test member
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'name' => 'Test Member',
        'phone' => '+919876543211',
        'relationship' => 'Family'
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $result = json_decode($response, true);
    
    if ($result && isset($result['data']['id'])) {
        $member_id = $result['data']['id'];
        echo "✓ Created member ID: $member_id\n\n";
    } else {
        echo "✗ Failed to create member\n";
        echo "Response: $response\n";
        exit(1);
    }
}

// Test 1: Create Member Address
echo "Test 1: CREATE Member Address\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'label' => 'Home',
    'apartment' => '201',
    'floor' => '2',
    'building_name' => 'Test Building',
    'area' => 'Bandra',
    'city' => 'Mumbai',
    'state' => 'Maharashtra',
    'postal_code' => '400050',
    'is_default' => true
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $token",
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$result = json_decode($response, true);

$address_id = null;
if ($result && isset($result['data']['id'])) {
    echo "✓ PASS: Address created with ID {$result['data']['id']}\n";
    $address_id = $result['data']['id'];
    $passed++;
} else {
    echo "✗ FAIL: " . ($result['message'] ?? 'Unknown error') . "\n";
    echo "Response: " . json_encode($result) . "\n";
    $failed++;
}
echo "\n";

// Test 2: List Member Addresses
echo "Test 2: LIST Member Addresses\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $token",
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$result = json_decode($response, true);

if ($result && isset($result['count']) && $result['count'] > 0) {
    echo "✓ PASS: Found {$result['count']} address(es)\n";
    $passed++;
} else {
    echo "✗ FAIL: Expected at least 1 address\n";
    $failed++;
}
echo "\n";

// Test 3: Get Single Member Address
if ($address_id) {
    echo "Test 3: GET Single Member Address\n";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses/$address_id");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $result = json_decode($response, true);

    if ($result && isset($result['data']['id']) && $result['data']['id'] == $address_id) {
        echo "✓ PASS: Retrieved address ID $address_id\n";
        $passed++;
    } else {
        echo "✗ FAIL: Could not retrieve address\n";
        $failed++;
    }
    echo "\n";

    // Test 4: Update Member Address
    echo "Test 4: UPDATE Member Address\n";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses/$address_id");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'label' => 'Office',
        'apartment' => '501',
        'floor' => '5',
        'building_name' => 'Updated Building',
        'area' => 'Worli',
        'city' => 'Mumbai',
        'state' => 'Maharashtra',
        'is_default' => true
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $result = json_decode($response, true);

    if ($result && isset($result['data']) && $result['data']['label'] == 'Office') {
        echo "✓ PASS: Address updated (label changed to Office)\n";
        $passed++;
    } else {
        echo "✗ FAIL: Could not update address\n";
        echo "Response: " . json_encode($result) . "\n";
        $failed++;
    }
    echo "\n";

    // Test 5: Create Another Address
    echo "Test 5: CREATE Second Address\n";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'label' => 'Other',
        'apartment' => '102',
        'city' => 'Pune',
        'state' => 'Maharashtra',
        'is_default' => false
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $result = json_decode($response, true);
    $address_id_2 = null;

    if ($result && isset($result['data']['id'])) {
        echo "✓ PASS: Second address created\n";
        $address_id_2 = $result['data']['id'];
        $passed++;
    } else {
        echo "✗ FAIL: Could not create second address\n";
        $failed++;
    }
    echo "\n";

    // Test 6: List should show both
    echo "Test 6: LIST should show 2 addresses\n";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $result = json_decode($response, true);

    if ($result && isset($result['count']) && $result['count'] >= 2) {
        echo "✓ PASS: Found {$result['count']} addresses\n";
        $passed++;
    } else {
        echo "✗ FAIL: Expected at least 2 addresses\n";
        $failed++;
    }
    echo "\n";

    // Test 7: Delete Member Address
    if ($address_id_2) {
        echo "Test 7: DELETE Member Address\n";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses/$address_id_2");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "DELETE");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $token",
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $result = json_decode($response, true);

        if ($result && $result['success'] === true) {
            echo "✓ PASS: Address deleted successfully\n";
            $passed++;
        } else {
            echo "✗ FAIL: Could not delete address\n";
            $failed++;
        }
        echo "\n";
    }

    // Test 8: Verify deleted
    echo "Test 8: VERIFY Deletion\n";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, "$BASE_URL/user/members/$member_id/addresses");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $token",
        'Content-Type: application/json'
    ]);

    $response = curl_exec($ch);
    $result = json_decode($response, true);

    if ($result && isset($result['count']) && $result['count'] == 1) {
        echo "✓ PASS: Confirmed deletion (1 address remains)\n";
        $passed++;
    } else {
        echo "✗ FAIL: Delete verification failed. Count: " . ($result['count'] ?? 'unknown') . "\n";
        $failed++;
    }
    echo "\n";
}

// Summary
echo "=== Test Summary ===\n";
echo "✓ Passed: $passed\n";
echo "✗ Failed: $failed\n";
echo "Total: " . ($passed + $failed) . "\n";

if ($failed === 0) {
    echo "\n🎉 All tests passed!\n";
} else {
    echo "\n⚠️  Some tests failed. Please check the errors above.\n";
}
?>
