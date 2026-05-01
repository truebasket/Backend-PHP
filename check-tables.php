<?php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/bootstrap/app.php';

echo "=== USERS TABLE CONTENTS ===\n";
$users = DB::table('users')->select('id', 'name', 'email', 'phone', 'is_active')->limit(10)->get();
foreach ($users as $user) {
    echo "ID: {$user->id}, Name: {$user->name}, Email: {$user->email}, Phone: {$user->phone}, Active: {$user->is_active}\n";
}
echo "\nTotal users: " . DB::table('users')->count() . "\n";

echo "\n=== ADMIN USERS TABLE CONTENTS ===\n";
$admins = DB::table('admin_users')->select('id', 'name', 'email', 'api_token', 'status')->limit(10)->get();
foreach ($admins as $admin) {
    echo "ID: {$admin->id}, Name: {$admin->name}, Email: {$admin->email}, Status: {$admin->status}\n";
}
echo "Total admins: " . DB::table('admin_users')->count() . "\n";
?>
