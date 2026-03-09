<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GoogleMapsLocationService implements LocationServiceInterface
{
    private string $apiKey;
    private string $baseUrl = 'https://maps.googleapis.com/maps/api';
    private int $cacheTtl;

    public function __construct()
    {
        $this->apiKey = config('location.google_maps.places_api_key');
        $this->cacheTtl = config('location.cache.ttl', 3600);
    }

    /**
     * Search locations using Google Places API
     */
    public function search(string $query): array
    {
        if (strlen($query) < 2) {
            return [];
        }

        try {
            // Check cache first
            $cacheKey = 'location_search_' . md5($query);
            if (config('location.cache.enabled')) {
                $cached = Cache::get($cacheKey);
                if ($cached) {
                    return $cached;
                }
            }

            // Call Google Places Text Search API
            $response = Http::get("{$this->baseUrl}/place/textsearch/json", [
                'query' => $query,
                'key' => $this->apiKey,
                'region' => 'in', // India
            ]);

            if ($response->failed()) {
                Log::error('Google Places API error: ' . $response->body());
                return [];
            }

            $results = [];
            $data = $response->json();

            if ($data['status'] === 'OK' && isset($data['results'])) {
                foreach ($data['results'] as $place) {
                    $results[] = [
                        'id' => $place['place_id'] ?? null,
                        'area' => $this->extractArea($place['formatted_address']),
                        'locality' => $this->extractLocality($place['formatted_address']),
                        'city' => $this->extractCity($place['formatted_address']),
                        'state' => $this->extractState($place['formatted_address']),
                        'country' => $place['formatted_address'] ?? 'India',
                        'latitude' => $place['geometry']['location']['lat'] ?? null,
                        'longitude' => $place['geometry']['location']['lng'] ?? null,
                        'formatted_address' => $place['formatted_address'] ?? '',
                        'place_id' => $place['place_id'] ?? null,
                    ];
                }
            }

            // Cache results
            if (config('location.cache.enabled')) {
                Cache::put($cacheKey, $results, $this->cacheTtl);
            }

            return array_slice($results, 0, config('location.max_results', 10));
        } catch (\Exception $e) {
            Log::error('Location search error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get location details by coordinates (Reverse Geocoding)
     */
    public function getLocationByCoordinates(float $latitude, float $longitude): ?array
    {
        try {
            $cacheKey = "location_reverse_{$latitude}_{$longitude}";
            
            if (config('location.cache.enabled')) {
                $cached = Cache::get($cacheKey);
                if ($cached) {
                    return $cached;
                }
            }

            $response = Http::get("{$this->baseUrl}/geocode/json", [
                'latlng' => "{$latitude},{$longitude}",
                'key' => $this->apiKey,
            ]);

            if ($response->failed()) {
                Log::error('Google Geocoding API error: ' . $response->body());
                return null;
            }

            $data = $response->json();

            if ($data['status'] === 'OK' && isset($data['results'][0])) {
                $result = $data['results'][0];
                $location = [
                    'area' => $this->extractArea($result['formatted_address']),
                    'locality' => $this->extractLocality($result['formatted_address']),
                    'city' => $this->extractCity($result['formatted_address']),
                    'state' => $this->extractState($result['formatted_address']),
                    'country' => $result['formatted_address'] ?? 'India',
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'formatted_address' => $result['formatted_address'] ?? '',
                    'place_id' => $result['place_id'] ?? null,
                ];

                if (config('location.cache.enabled')) {
                    Cache::put($cacheKey, $location, $this->cacheTtl);
                }

                return $location;
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Reverse geocoding error: ' . $e->getMessage());
            return null;
        }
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
     * Calculate distance using Haversine formula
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

    /**
     * Extract area from address
     */
    private function extractArea(string $address): string
    {
        $parts = explode(',', $address);
        return trim($parts[0] ?? '');
    }

    /**
     * Extract locality from address
     */
    private function extractLocality(string $address): string
    {
        $parts = explode(',', $address);
        return trim($parts[1] ?? '');
    }

    /**
     * Extract city from address
     */
    private function extractCity(string $address): string
    {
        $parts = explode(',', $address);
        $parts = array_map('trim', $parts);

        // Usually city is 3rd or 4th element
        foreach ($parts as $part) {
            if (strlen($part) > 3 && strlen($part) < 30 && !is_numeric($part)) {
                return $part;
            }
        }

        return trim($parts[count($parts) - 2] ?? '');
    }

    /**
     * Extract state from address
     */
    private function extractState(string $address): string
    {
        $parts = explode(',', $address);
        $parts = array_map('trim', $parts);

        // Last part is usually postal code, second-to-last is state
        return trim($parts[count($parts) - 2] ?? 'Delhi');
    }
}
