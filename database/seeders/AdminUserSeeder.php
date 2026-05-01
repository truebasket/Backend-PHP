<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Super Admin
        AdminUser::updateOrCreate(
            ['email' => 'admin@pronto.local'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password123'),
                'role' => 'Super Admin',
                'permissions' => json_encode(['*']),
                'status' => 'active'
            ]
        );

        // Create Manager
        AdminUser::updateOrCreate(
            ['email' => 'manager@pronto.local'],
            [
                'name' => 'Manager',
                'password' => bcrypt('password123'),
                'role' => 'Manager',
                'permissions' => json_encode(['view_users', 'edit_bookings', 'view_payments']),
                'status' => 'active'
            ]
        );

        // Create Support Agent
        AdminUser::updateOrCreate(
            ['email' => 'support@pronto.local'],
            [
                'name' => 'Support Agent',
                'password' => bcrypt('password123'),
                'role' => 'Support',
                'permissions' => json_encode(['view_complaints', 'respond_tickets']),
                'status' => 'active'
            ]
        );

        echo "Admin users created successfully!";
    }
}
