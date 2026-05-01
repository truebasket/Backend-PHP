<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Check partner location
$partner = App\Models\Partner::find(1);
echo "Partner ID: " . $partner->id . "\n";
echo "Partner Location: lat=" . ($partner->current_latitude ?? 'NULL') . ", lng=" . ($partner->current_longitude ?? 'NULL') . "\n";
echo "Partner is_online: " . ($partner->is_online ? 'YES' : 'NO') . "\n";
echo "\n";

// Check bookings without partner
$bookings = App\Models\Booking::whereNull('partner_id')->get();
echo "Bookings without partner: " . $bookings->count() . "\n";
echo "--------------------------------\n";

foreach ($bookings as $b) {
    echo "Booking ID: " . $b->id . "\n";
    echo "  Status: " . $b->status . "\n";
    echo "  Address ID: " . $b->address_id . "\n";
    echo "  Rejected by: " . (is_array($b->rejected_by_partners) ? json_encode($b->rejected_by_partners) : 'NULL') . "\n";
    
    $addr = $b->address;
    if ($addr) {
        echo "  Address lat: " . ($addr->latitude ?? 'NULL') . "\n";
        echo "  Address lng: " . ($addr->longitude ?? 'NULL') . "\n";
    } else {
        echo "  Address: NOT FOUND\n";
    }
    echo "\n";
}
