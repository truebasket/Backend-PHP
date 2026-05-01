<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

try {
    // Add lock_location column if it doesn't exist
    DB::statement("
        ALTER TABLE partners 
        ADD COLUMN IF NOT EXISTS lock_location TINYINT(1) DEFAULT 0 
        COMMENT 'When true, prevents automatic GPS location updates (for testing)' 
        AFTER location_updated_at
    ");
    
    echo "✓ Added lock_location column\n\n";
    
    // Lock partner 1 and set Delhi coordinates
    DB::table('partners')
        ->where('id', 1)
        ->update([
            'current_latitude' => 28.71830000,
            'current_longitude' => 77.10250000,
            'lock_location' => 1,
            'location_updated_at' => now()
        ]);
    
    echo "✓ Partner 1 location locked at Delhi coordinates\n";
    echo "  Latitude: 28.71830000\n";
    echo "  Longitude: 77.10250000\n";
    echo "  Lock: ENABLED\n\n";
    
    // Show current status
    $partner = DB::table('partners')->where('id', 1)->first();
    echo "Current partner status:\n";
    echo "  current_latitude: {$partner->current_latitude}\n";
    echo "  current_longitude: {$partner->current_longitude}\n";
    echo "  lock_location: " . ($partner->lock_location ? 'LOCKED' : 'UNLOCKED') . "\n";
    echo "\n✓ SUCCESS! Location will NOT change when app sends GPS updates.\n";
    
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
