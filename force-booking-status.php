<?php
// Usage: php force-booking-status.php <booking_id> <status>
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$id     = (int)($argv[1] ?? 0);
$status = $argv[2] ?? 'pending';

$allowed = ['pending','finding','accepted','in_progress','completed','cancelled'];
if (!$id || !in_array($status, $allowed)) {
    echo "Usage: php force-booking-status.php <id> <status>\n";
    exit(1);
}

$rows = \App\Models\Booking::where('id', $id)->update(['status' => $status]);
echo $rows ? "OK:$id=$status" : "NOT_FOUND";
