<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

echo "=== LIVE SERVER FIX SCRIPT ===\n\n";

try {
    // 1. Add lock_location column if missing
    echo "1. Checking lock_location column...\n";
    $columns = collect(DB::select("SHOW COLUMNS FROM partners"))->pluck('Field')->toArray();
    
    if (!in_array('lock_location', $columns)) {
        DB::statement("
            ALTER TABLE partners 
            ADD COLUMN lock_location TINYINT(1) DEFAULT 0 
            COMMENT 'When true, prevents automatic GPS location updates (for testing)' 
            AFTER location_updated_at
        ");
        echo "   ✓ Added lock_location column\n\n";
    } else {
        echo "   ✓ lock_location already exists\n\n";
    }
    
    // 2. Clear all caches
    echo "2. Clearing caches...\n";
    Artisan::call('config:clear');
    echo "   ✓ Config cleared\n";
    
    Artisan::call('cache:clear');
    echo "   ✓ Cache cleared\n";
    
    Artisan::call('route:clear');
    echo "   ✓ Routes cleared\n";
    
    Artisan::call('view:clear');
    echo "   ✓ Views cleared\n";
    
    echo "\n3. Testing job-requests API...\n";
    
    // Test the query that job-requests uses
    $testQuery = DB::table('bookings')
        ->where('partner_id', 1)
        ->where('status', 'pending')
        ->count();
    
    echo "   ✓ Query works! Found {$testQuery} pending bookings\n";
    
    echo "\n✓✓✓ ALL FIXES APPLIED! ✓✓✓\n";
    echo "\nNow try the API again:\n";
    echo "GET http://184.168.98.37/api/partner/job-requests\n";
    
} catch (\Exception $e) {
    echo "\n❌ ERROR:\n";
    echo $e->getMessage() . "\n";
    echo "\nFull error:\n";
    echo $e->getTraceAsString() . "\n";
}
