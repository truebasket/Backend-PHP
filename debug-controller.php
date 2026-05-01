<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Simulate an authenticated request
$user = \App\Models\User::find(6);
auth()->setUser($user);

echo "=== SIMULATING API REQUEST ===\n\n";
echo "Auth User: " . auth()->user()->id . "\n";
echo "Auth User Name: " . auth()->user()->name . "\n";

// Try the exact query from the controller
echo "\n=== CONTROLLER LOGIC TEST ===\n";

try {
    $memberId = 5;
    $user = auth()->user();
    
    echo "user->id: {$user->id}\n";
    
    // This is the exact code from MemberAddressController@index
    $member = \App\Models\UserMember::where('id', $memberId)
        ->where('user_id', $user->id)
        ->firstOrFail();
    
    echo "✓ Member found!\n";
    echo "Member ID: {$member->id}\n";
    
    // Now test the address query
    $addresses = \App\Models\MemberAddress::where('user_member_id', $member->id)
        ->orderBy('is_default', 'desc')
        ->orderBy('created_at', 'desc')
        ->get();
    
    echo "Addresses count: {$addresses->count()}\n";
    
    // This is what the API should return
    $response = [
        'success' => true,
        'data' => $addresses,
        'count' => $addresses->count(),
    ];
    
    echo "\nResponse that SHOULD be returned:\n";
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    
} catch (\Exception $e) {
    echo "✗ Exception caught!\n";
    echo "Exception: " . get_class($e) . "\n";
    echo "Message: " . $e->getMessage() . "\n";
}

echo "\n\n=== ROUTE REGISTRATION CHECK ===\n";

// Load routes and check if member addresses route is registered
$routes = \Route::getRoutes();
echo "Routes containing 'members' and 'addresses':\n";
foreach ($routes as $route) {
    $path = $route->uri();
    if (strpos($path, 'members') !== false && strpos($path, 'addresses') !== false) {
        echo "✓ " . $route->methods()[0] . " /" . $path . "\n";
    }
}
?>
