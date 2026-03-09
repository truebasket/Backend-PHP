<?php

namespace App\Services;

class MockLocationService implements LocationServiceInterface
{
    /**
     * Mock location database (for development/testing)
     */
    private array $mockLocations = [
        // Noida Locations
        ['id' => 1, 'area' => 'Sector 45', 'locality' => 'Noida', 'city' => 'Noida', 'state' => 'UP', 'latitude' => 28.5921, 'longitude' => 77.3677, 'country' => 'India'],
        ['id' => 2, 'area' => 'Sector 50', 'locality' => 'Noida', 'city' => 'Noida', 'state' => 'UP', 'latitude' => 28.5812, 'longitude' => 77.3901, 'country' => 'India'],
        ['id' => 3, 'area' => 'Sector 62', 'locality' => 'Noida', 'city' => 'Noida', 'state' => 'UP', 'latitude' => 28.4595, 'longitude' => 77.3848, 'country' => 'India'],

        // Delhi Rohini
        ['id' => 4, 'area' => 'Rohini', 'locality' => 'Rohini', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.7499, 'longitude' => 77.0323, 'country' => 'India'],
        ['id' => 5, 'area' => 'Sector 7', 'locality' => 'Rohini', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.7529, 'longitude' => 77.0387, 'country' => 'India'],
        ['id' => 6, 'area' => 'Sector 8', 'locality' => 'Rohini', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.7539, 'longitude' => 77.0412, 'country' => 'India'],
        ['id' => 7, 'area' => 'Sector 10', 'locality' => 'Rohini', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.7480, 'longitude' => 77.0289, 'country' => 'India'],

        // Delhi Pitampura
        ['id' => 8, 'area' => 'Pitampura', 'locality' => 'Pitampura', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.7289, 'longitude' => 77.1101, 'country' => 'India'],
        ['id' => 9, 'area' => 'Sector C-1', 'locality' => 'Pitampura', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.7301, 'longitude' => 77.1089, 'country' => 'India'],

        // Delhi Dwarka
        ['id' => 10, 'area' => 'Dwarka', 'locality' => 'Dwarka', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.5844, 'longitude' => 77.0489, 'country' => 'India'],
        ['id' => 11, 'area' => 'Sector 11', 'locality' => 'Dwarka', 'city' => 'Delhi', 'state' => 'Delhi', 'latitude' => 28.5921, 'longitude' => 77.0345, 'country' => 'India'],

        // Ghaziabad
        ['id' => 12, 'area' => 'Indirapuram', 'locality' => 'Indirapuram', 'city' => 'Ghaziabad', 'state' => 'UP', 'latitude' => 28.6139, 'longitude' => 77.4123, 'country' => 'India'],
        ['id' => 13, 'area' => 'Vaishali', 'locality' => 'Vaishali', 'city' => 'Ghaziabad', 'state' => 'UP', 'latitude' => 28.6008, 'longitude' => 77.3489, 'country' => 'India'],
    ];

    /**
     * Search locations by query
     */
    public function search(string $query): array
    {
        if (strlen($query) < 2) {
            return [];
        }

        $queryLower = strtolower($query);
        $filtered = array_filter($this->mockLocations, function ($location) use ($queryLower) {
            return strpos(strtolower($location['area']), $queryLower) !== false ||
                   strpos(strtolower($location['locality']), $queryLower) !== false ||
                   strpos(strtolower($location['city']), $queryLower) !== false;
        });

        return array_values($filtered);
    }

    /**
     * Get location by coordinates (reverse geocoding mock)
     */
    public function getLocationByCoordinates(float $latitude, float $longitude): ?array
    {
        // Find the closest mock location to these coordinates
        $closest = null;
        $minDistance = PHP_FLOAT_MAX;

        foreach ($this->mockLocations as $location) {
            $distance = $this->calculateDistance(
                $latitude,
                $longitude,
                $location['latitude'],
                $location['longitude']
            );

            if ($distance < $minDistance) {
                $minDistance = $distance;
                $closest = $location;
            }
        }

        return $closest;
    }

    /**
     * Check if location is within service area
     */
    public function isWithinServiceArea(float $latitude, float $longitude): bool
    {
        $serviceAreas = config('location.service_areas');

        foreach ($serviceAreas as $area) {
            $distance = $this->calculateDistance(
                $latitude,
                $longitude,
                $area['center']['latitude'],
                $area['center']['longitude']
            );

            if ($distance <= $area['radius']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get service areas
     */
    public function getServiceAreas(): array
    {
        return config('location.service_areas');
    }

    /**
     * Calculate distance between two coordinates using Haversine formula
     */
    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * asin(sqrt($a));

        return $earthRadius * $c;
    }
}
