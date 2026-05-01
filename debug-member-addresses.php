<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== USER_MEMBERS TABLE ===\n";
$members = \App\Models\UserMember::all();
foreach($members as $m) {
    echo "ID: {$m->id}, user_id: {$m->user_id}, name: {$m->name}\n";
}

echo "\n=== MEMBER_ADDRESSES TABLE ===\n";
$addresses = \App\Models\MemberAddress::all();
if($addresses->count() > 0) {
    foreach($addresses as $a) {
        echo "ID: {$a->id}, member_id: {$a->user_member_id}, city: {$a->city}\n";
    }
} else {
    echo "Table is EMPTY (normal for first test)\n";
}

echo "\n=== THE ISSUE ===\n";
$member5 = \App\Models\UserMember::find(5);
if ($member5) {
    echo "Member ID 5 found!\n";
    echo "Member user_id: {$member5->user_id}\n";
    echo "Member name: {$member5->name}\n";
} else {
    echo "Member ID 5 NOT FOUND in database\n";
}
?>
