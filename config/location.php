<?php

return [
    /**
     * Location service provider
     * Options: 'mock', 'google-maps'
     * 
     * Use 'mock' for development/testing
     * Use 'google-maps' for production with real API
     */
    'provider' => env('LOCATION_PROVIDER', 'mock'),

    /**
     * Google Maps API Configuration
     * Get API keys from: https://console.cloud.google.com
     */
    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY'),
        'places_api_key' => env('GOOGLE_PLACES_API_KEY'),
        'geocoding_api_key' => env('GOOGLE_GEOCODING_API_KEY'),
    ],

    /**
     * Geolocation API Configuration
     * For browser-based geolocation
     */
    'geolocation' => [
        'timeout' => env('GEOLOCATION_TIMEOUT', 10000), // milliseconds
        'enable_high_accuracy' => env('GEOLOCATION_HIGH_ACCURACY', true),
    ],

    /**
     * Service areas (cities/regions we operate in)
     */
    'service_areas' => [
        [
            'name' => 'Delhi NCR',
            'cities' => ['Delhi', 'Noida', 'Ghaziabad', 'Gurugram', 'Faridabad'],
            'center' => ['latitude' => 28.6139, 'longitude' => 77.2090],
            'radius' => 50, // km
        ],
    ],

    /**
     * Search radius for location queries (in kilometers)
     */
    'search_radius' => env('LOCATION_SEARCH_RADIUS', 50),

    /**
     * Maximum results per search
     */
    'max_results' => env('LOCATION_MAX_RESULTS', 10),

    /**
     * Cache location results for performance
     */
    'cache' => [
        'enabled' => env('LOCATION_CACHE_ENABLED', true),
        'ttl' => env('LOCATION_CACHE_TTL', 3600), // seconds
    ],
];
