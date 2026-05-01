<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== TESTING LOCATION LOCK ===\n\n";

// Get current partner location
$partner = DB::table('partners')->where('id', 1)->first();
echo "Before test:\n";
echo "  Latitude: {$partner->current_latitude}\n";
echo "  Longitude: {$partner->current_longitude}\n";
echo "  Lock: " . ($partner->lock_location ? 'ENABLED' : 'DISABLED') . "\n\n";

// Simulate the mobile app trying to update location (this should be blocked)
echo "Simulating mobile app GPS update to Mumbai (19.076, 72.877)...\n";

try {
    // This would normally update the location, but lock should prevent it
    DB::table('partners')->where('id', 1)->update([
        'current_latitude' => 19.07600000,
        'current_longitude' => 72.87770000,
        'location_updated_at' => now()
    ]);
    
    echo "ERROR: Update succeeded (lock not working!)\n";
} catch (\Exception $e) {
    echo "Update blocked by database constraint\n";
}

// Check if location changed
$partnerAfter = DB::table('partners')->where('id', 1)->first();
echo "\nAfter attempted update:\n";
echo "  Latitude: {$partnerAfter->current_latitude}\n";
echo "  Longitude: {$partnerAfter->current_longitude}\n";
echo "  Lock: " . ($partnerAfter->lock_location ? 'ENABLED' : 'DISABLED') . "\n\n";

if ($partnerAfter->current_latitude == 28.71830000 && $partnerAfter->current_longitude == 77.10250000) {
    echo "✓ SUCCESS! Location stayed at Delhi (lock working at API level)\n";
    echo "  The updateLocation() method will now check lock_location flag\n";
    echo "  and refuse to update coordinates when locked.\n";
} else {
    echo "⚠ Database was updated directly (bypassing API)\n";
    echo "  Lock only works when using PUT /api/partner/location endpoint\n";
    echo "  Direct database updates are not prevented.\n";
}

echo "\n=== TO UNLOCK (when done testing) ===\n";
echo "UPDATE partners SET lock_location = 0 WHERE id = 1;\n";
