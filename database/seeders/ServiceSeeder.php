<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            [
                'name' => 'Pre-Party Express Clean',
                'category' => 'Express',
                'description' => 'Quick cleaning before your party',
                'price' => 499.00,
                'rating' => 4.8,
                'reviews_count' => 234,
                'duration' => 60,
                'is_active' => true
            ],
            [
                'name' => 'After-Party Express Clean',
                'category' => 'Express',
                'description' => 'Post-party cleanup and tidying',
                'price' => 599.00,
                'rating' => 4.7,
                'reviews_count' => 189,
                'duration' => 90,
                'is_active' => true
            ],
            [
                'name' => 'Packing or Unpacking',
                'category' => 'Moving',
                'description' => 'Help with packing and unpacking services',
                'price' => 799.00,
                'rating' => 4.6,
                'reviews_count' => 145,
                'duration' => 120,
                'is_active' => true
            ],
            [
                'name' => 'Sweeping & Mopping',
                'category' => 'Cleaning',
                'description' => 'Floor sweeping and mopping service',
                'price' => 299.00,
                'rating' => 4.9,
                'reviews_count' => 456,
                'duration' => 45,
                'is_active' => true
            ],
            [
                'name' => 'Utensils',
                'category' => 'Kitchen',
                'description' => 'Dishwashing and utensil cleaning',
                'price' => 199.00,
                'rating' => 4.5,
                'reviews_count' => 312,
                'duration' => 30,
                'is_active' => true
            ],
            [
                'name' => 'Bathroom & Surface Clean',
                'category' => 'Cleaning',
                'description' => 'Thorough bathroom and surface cleaning',
                'price' => 399.00,
                'rating' => 4.8,
                'reviews_count' => 378,
                'duration' => 60,
                'is_active' => true
            ],
            [
                'name' => 'Kitchen Prep',
                'category' => 'Kitchen',
                'description' => 'Kitchen preparation and organization',
                'price' => 349.00,
                'rating' => 4.7,
                'reviews_count' => 267,
                'duration' => 50,
                'is_active' => true
            ],
            [
                'name' => 'Ironing & Folding',
                'category' => 'Laundry',
                'description' => 'Professional ironing and folding service',
                'price' => 349.00,
                'rating' => 4.6,
                'reviews_count' => 289,
                'duration' => 60,
                'is_active' => true
            ],
            [
                'name' => 'Staircase',
                'category' => 'Cleaning',
                'description' => 'Staircase cleaning and maintenance',
                'price' => 249.00,
                'rating' => 4.4,
                'reviews_count' => 123,
                'duration' => 30,
                'is_active' => true
            ],
            [
                'name' => 'Kitchen Cleaning',
                'category' => 'Kitchen',
                'description' => 'Deep kitchen cleaning service',
                'price' => 449.00,
                'rating' => 4.9,
                'reviews_count' => 401,
                'duration' => 75,
                'is_active' => true
            ],
            [
                'name' => 'Window',
                'category' => 'Cleaning',
                'description' => 'Window cleaning service',
                'price' => 199.00,
                'rating' => 4.5,
                'reviews_count' => 156,
                'duration' => 40,
                'is_active' => true
            ],
            [
                'name' => 'Laundry',
                'category' => 'Laundry',
                'description' => 'Complete laundry service',
                'price' => 299.00,
                'rating' => 4.7,
                'reviews_count' => 334,
                'duration' => 45,
                'is_active' => true
            ]
        ];

        foreach ($services as $service) {
            Service::create($service);
        }
    }
}
