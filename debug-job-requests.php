<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Booking;

header('Content-Type: application/json');

try {
    // Check if we can connect to database
    DB::connection()->getPdo();
    echo json_encode(['db_connection' => 'OK']) . "\n\n";
    
    // Check if bookings table exists and has required columns
    $columns = DB::select("SHOW COLUMNS FROM bookings");
    echo "Bookings table columns:\n";
    foreach ($columns as $col) {
        echo "  - {$col->Field} ({$col->Type})\n";
    }
    echo "\n";
    
    // Check if partners table has lock_location
    $partnerColumns = DB::select("SHOW COLUMNS FROM partners");
    $hasLockLocation = false;
    foreach ($partnerColumns as $col) {
        if ($col->Field === 'lock_location') {
            $hasLockLocation = true;
            break;
        }
    }
    echo "Partners table has lock_location: " . ($hasLockLocation ? 'YES' : 'NO') . "\n\n";
    
    // Try to query bookings like the API does
    echo "Testing job requests query...\n";
    $bookings = Booking::where('partner_id', 1)
        ->where('status', 'pending')
        ->with(['user', 'service'])
        ->orderBy('created_at', 'desc')
        ->get();
    
    echo "Query successful! Found " . count($bookings) . " pending bookings.\n";
    
    if (count($bookings) > 0) {
        $first = $bookings[0];
        echo "\nFirst booking data:\n";
        echo "  ID: {$first->id}\n";
        echo "  User: " . ($first->user?->name ?? 'NULL') . "\n";
        echo "  Service: " . ($first->service?->name ?? 'NULL') . "\n";
        echo "  Subtotal: {$first->subtotal}\n";
        echo "  Location: " . ($first->location ?? 'NULL') . "\n";
        echo "  Duration: " . ($first->duration ?? 'NULL') . "\n";
    }
    
    echo "\n✓ No errors found!\n";
    
} catch (\Exception $e) {
    echo "\n❌ ERROR FOUND:\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
}
