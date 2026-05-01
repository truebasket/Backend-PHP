<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Testing JSON_CONTAINS with bookings...\n\n";

// Test each condition separately
echo "1. Bookings with partner_id = NULL:\n";
$count1 = DB::table('bookings')->whereNull('partner_id')->count();
echo "   Count: $count1\n\n";

echo "2. Bookings with partner_id = NULL AND rejected_by_partners IS NULL:\n";
$bookings2 = DB::table('bookings')
    ->whereNull('partner_id')
    ->whereNull('rejected_by_partners')
    ->get(['id', 'status', 'rejected_by_partners']);
echo "   Count: " . $bookings2->count() . "\n";
foreach ($bookings2 as $b) {
    echo "   - Booking {$b->id}: status={$b->status}\n";
}
echo "\n";

echo "3. Bookings with partner_id = NULL AND NOT rejected by partner 1:\n";
$bookings3 = DB::table('bookings')
    ->whereNull('partner_id')
    ->where(function($query) {
        $query->whereNull('rejected_by_partners')
            ->orWhereRaw("NOT JSON_CONTAINS(rejected_by_partners, ?)", ['"1"']);
    })
    ->get(['id', 'status', 'rejected_by_partners']);
echo "   Count: " . $bookings3->count() . "\n";
foreach ($bookings3 as $b) {
    echo "   - Booking {$b->id}: status={$b->status}, rejected=" . ($b->rejected_by_partners ?? 'NULL') . "\n";
}
echo "\n";

echo "4. Full query with distance check:\n";
$lat = 28.7183;
$lng = 77.1025;
$radius = 10;

$bookings4 = DB::table('bookings')
    ->join('addresses', 'bookings.address_id', '=', 'addresses.id')
    ->selectRaw("bookings.*, addresses.latitude, addresses.longitude")
    ->whereNull('bookings.partner_id')
    ->where(function($query) {
        $query->whereNull('bookings.rejected_by_partners')
            ->orWhereRaw("NOT JSON_CONTAINS(bookings.rejected_by_partners, ?)", ['"1"']);
    })
    ->get();
    
echo "   Count: " . $bookings4->count() . "\n";
foreach ($bookings4 as $b) {
    echo "   - Booking {$b->id}: lat={$b->latitude}, lng={$b->longitude}\n";
}
