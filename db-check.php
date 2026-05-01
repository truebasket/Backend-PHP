<?php
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = \Illuminate\Http\Request::capture()
);

echo "Users in database:\n";
$users = \App\Models\User::limit(5)->get(['id', 'name', 'email', 'phone', 'is_active']);
foreach ($users as $u) {
    echo "- ID: {$u->id}, Name: {$u->name}, Email: {$u->email}, Active: {$u->is_active}\n";
}

echo "\nAdmins in database:\n";
$admins = \App\Models\AdminUser::limit(5)->get(['id', 'name', 'email', 'status']);
foreach ($admins as $a) {
    echo "- ID: {$a->id}, Name: {$a->name}, Email: {$a->email}, Status: {$a->status}\n";
}

echo "\nTotal Users: " . \App\Models\User::count() . "\n";
echo "Total Admins: " . \App\Models\AdminUser::count() . "\n"; 
?>
