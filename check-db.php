echo 'USERS:';
DB::table('users')->select('id','name','email','phone','is_active')->limit(10)->get()->each(function($u) { 
    echo "\nID: {$u->id}, Name: {$u->name}, Email: {$u->email}, Phone: {$u->phone}, Active: {$u->is_active}"; 
});
echo "\n\nTotal Users: " . DB::table('users')->count();
echo "\n\nADMINS:";
DB::table('admin_users')->select('id','name','email','status')->limit(10)->get()->each(function($a) { 
    echo "\nID: {$a->id}, Name: {$a->name}, Email: {$a->email}, Status: {$a->status}"; 
});
echo "\n\nTotal Admins: " . DB::table('admin_users')->count();
echo "\n\n=== Testing PHP API Call ===\n";
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'http://localhost:8000/api/admin/auth/login');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['email' => 'admin@pronto.local', 'password' => 'password123']));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "Login Status: $status\n";
echo "Response: " . substr($response, 0, 500) . "\n";
