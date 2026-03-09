<?php

namespace App\Services;

interface LocationServiceInterface
{
    /**
     * Search locations by query string
     * 
     * @param string $query
     * @return array
     */
    public function search(string $query): array;

    /**
     * Get location details by coordinates
     * Used for reverse geocoding
     * 
     * @param float $latitude
     * @param float $longitude
     * @return array|null
     */
    public function getLocationByCoordinates(float $latitude, float $longitude): ?array;

    /**
     * Validate if location is within service area
     * 
     * @param float $latitude
     * @param float $longitude
     * @return bool
     */
    public function isWithinServiceArea(float $latitude, float $longitude): bool;

    /**
     * Get service areas
     * 
     * @return array
     */
    public function getServiceAreas(): array;

    /**
     * Calculate distance between two locations
     * 
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @return float Distance in km
     */
    public function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float;
}
