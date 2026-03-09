<?php
define('LARAVEL_START', microtime(true));
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$phone = $argv[1] ?? '9876543210';
$user = \App\Models\User::where('phone', $phone)->first();
echo $user ? $user->otp : '';
