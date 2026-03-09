<?php

namespace App\Services;

use RuntimeException;

class LocationServiceFactory
{
    /**
     * Create appropriate location service based on configuration
     * 
     * @return LocationServiceInterface
     * @throws RuntimeException
     */
    public static function make(): LocationServiceInterface
    {
        $provider = config('location.provider', 'mock');

        return match ($provider) {
            'mock' => new MockLocationService(),
            'google-maps' => new GoogleMapsLocationService(),
            default => throw new RuntimeException("Unsupported location provider: {$provider}"),
        };
    }

    /**
     * Create mock location service
     */
    public static function mock(): LocationServiceInterface
    {
        return new MockLocationService();
    }

    /**
     * Create Google Maps location service
     */
    public static function googleMaps(): LocationServiceInterface
    {
        return new GoogleMapsLocationService();
    }

    /**
     * Get current provider name
     */
    public static function provider(): string
    {
        return config('location.provider', 'mock');
    }
}
