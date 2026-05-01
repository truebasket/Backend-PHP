<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$partner = App\Models\Partner::find(1);
$lat = $partner->current_latitude;
$lng = $partner->current_longitude;
$radius = 10;

echo "Partner Location: $lat, $lng\n";
echo "Radius: $radius km\n";
echo "Partner ID: " . $partner->id . "\n";
echo "\n";

// Enable query log
DB::enableQueryLog();

// Run the exact query from controller
$jobs = App\Models\Booking::with(['user', 'address', 'services.service'])
    ->join('addresses', 'bookings.address_id', '=', 'addresses.id')
    ->selectRaw("bookings.*, (
        6371 * acos(
            cos(radians(?)) * cos(radians(addresses.latitude))
            * cos(radians(addresses.longitude) - radians(?))
            + sin(radians(?)) * sin(radians(addresses.latitude))
        )
    ) AS distance", [$lat, $lng, $lat])
    ->whereNull('bookings.partner_id')
    ->where(function ($query) use ($partner) {
        // Exclude bookings already rejected by this partner
        $query->whereNull('bookings.rejected_by_partners')
            ->orWhereRaw("NOT JSON_CONTAINS(bookings.rejected_by_partners, ?)", [json_encode($partner->id)]);
    })
    ->where(function ($query) use ($lat, $lng, $radius) {
        $query->whereNull('addresses.latitude')
            ->orWhereNull('addresses.longitude')
            ->orWhereRaw("(
                6371 * acos(
                    cos(radians(?)) * cos(radians(addresses.latitude))
                    * cos(radians(addresses.longitude) - radians(?))
                    + sin(radians(?)) * sin(radians(addresses.latitude))
                )
            ) < ?", [$lat, $lng, $lat, $radius]);
    })
    ->orderByRaw('distance ASC')
    ->get();

echo "Query Results: " . $jobs->count() . " bookings\n";
echo "\n";

// Show the SQL
$queries = DB::getQueryLog();
foreach ($queries as $q) {
    echo "SQL: " . $q['query'] . "\n";
    echo "Bindings: " . json_encode($q['bindings']) . "\n";
    echo "\n";
}

echo "Bookings found:\n";
foreach ($jobs as $job) {
    echo "ID: " . $job->id . ", Status: " . $job->status . ", Distance: " . (isset($job->distance) ? round($job->distance, 2) . " km" : "N/A") . "\n";
}
