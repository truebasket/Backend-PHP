<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$partner = App\Models\Partner::find(1);
$lat = 28.7183;
$lng = 77.1025;
$radius = 10;

echo "Testing without distance filter:\n\n";

$bookings = DB::table('bookings')
    ->join('addresses', 'bookings.address_id', '=', 'addresses.id')
    ->whereNull('bookings.partner_id')
    ->whereNull('bookings.rejected_by_partners')  // Simplified: only get bookings not rejected by anyone
    ->select('bookings.id', 'bookings.status', 'addresses.latitude', 'addresses.longitude')
    ->get();

echo "Count: " . $bookings->count() . "\n\n";

foreach ($bookings as $b) {
    // Calculate distance manually
    $dist = 6371 * acos(
        cos(deg2rad($lat)) * cos(deg2rad($b->latitude))
        * cos(deg2rad($b->longitude) - deg2rad($lng))
        + sin(deg2rad($lat)) * sin(deg2rad($b->latitude))
    );
    
    echo "Booking {$b->id}: status={$b->status}, lat={$b->latitude}, lng={$b->longitude}, distance=" . round($dist, 2) . " km\n";
}
