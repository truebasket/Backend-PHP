<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== DETAILED DEBUG ===\n\n";

// Simulate user
$user = \App\Models\User::find(6);
if ($user) {
    echo "✓ User 6 exists\n";
    echo "  Name: {$user->name}\n";
    echo "  Phone: {$user->phone}\n";
} else {
    echo "✗ User 6 NOT found\n";
}

echo "\n=== CHECKING MEMBER 5 ===\n";

// Try different queries
echo "\n1. Simple find (without user_id check):\n";
$member = \App\Models\UserMember::find(5);
if ($member) {
    echo "   ✓ Member found\n";
    echo "   ID: {$member->id}\n";
    echo "   user_id: {$member->user_id}\n";
    echo "   name: {$member->name}\n";
} else {
    echo "   ✗ Member 5 NOT found\n";
}

echo "\n2. Query with id AND user_id:\n";
$member2 = \App\Models\UserMember::where('id', 5)
    ->where('user_id', 6)
    ->first();

if ($member2) {
    echo "   ✓ Member found\n";
    echo "   ID: {$member2->id}\n";
    echo "   user_id: {$member2->user_id}\n";
} else {
    echo "   ✗ Member NOT found with query\n";
    echo "   This suggests member 5 is NOT user_id 6\n";
}

echo "\n3. ALL members with ID 5 (from ANY user):\n";
$all = \App\Models\UserMember::where('id', 5)->get();
foreach($all as $m) {
    echo "   - ID: {$m->id}, user_id: {$m->user_id}, name: {$m->name}\n";
}

echo "\n4. ALL members for user 6:\n";
$user6Members = \App\Models\UserMember::where('user_id', 6)->get();
echo "   Count: {$user6Members->count()}\n";
foreach($user6Members as $m) {
    echo "   - ID: {$m->id}, name: {$m->name}\n";
}

echo "\n=== TESTING THE EXACT QUERY FROM CONTROLLER ===\n";
try {
    $testMember = \App\Models\UserMember::where('id', 5)
        ->where('user_id', 6)
        ->firstOrFail();
    echo "✓ Query succeeded! This shouldn't happen if getting error\n";
} catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
    echo "✗ Query FAILED - Model not found\n";
    echo "   This means: Member 5 is NOT owned by user 6\n";
}

echo "\n=== ACTUAL DATABASE STATE ===\n";
$db = \DB::table('user_members')->get();
echo "All user_members:\n";
foreach($db as $row) {
    echo "ID: {$row->id}, user_id: {$row->user_id}, name: {$row->name}\n";
}
?>
