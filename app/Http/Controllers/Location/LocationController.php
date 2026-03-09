<?php

namespace App\Http\Controllers\Location;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use App\Services\LocationServiceFactory;

class LocationController extends Controller
{
    private $locationService;

    public function __construct()
    {
        // Get the configured location service (Mock or Google Maps)
        $this->locationService = LocationServiceFactory::make();
    }

    /**
     * Search locations by query
     * 
     * Supports:
     * - Mock Mode: Uses predefined mock locations (for development)
     * - Google Maps Mode: Uses Google Places API (for production)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        try {
            $query = $request->query('q');

            if (!$query || strlen($query) < 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Search query must be at least 2 characters',
                    'data' => []
                ], 400);
            }

            // Use the configured location service to search
            $locations = $this->locationService->search($query);

            return response()->json([
                'success' => true,
                'data' => $locations,
                'provider' => LocationServiceFactory::provider() // Debug info
            ], 200);
        } catch (\Exception $e) {
            Log::error('Location search error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error searching locations'
            ], 500);
        }
    }

    /**
     * Get location details by coordinates (Reverse Geocoding)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getByCoordinates(Request $request)
    {
        try {
            $request->validate([
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
            ]);

            $latitude = $request->input('latitude');
            $longitude = $request->input('longitude');

            // Check if location is within service area
            if (!$this->locationService->isWithinServiceArea($latitude, $longitude)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Location is outside our service area'
                ], 400);
            }

            $location = $this->locationService->getLocationByCoordinates($latitude, $longitude);

            if (!$location) {
                return response()->json([
                    'success' => false,
                    'message' => 'Could not fetch location details'
                ], 400);
            }

            return response()->json([
                'success' => true,
                'data' => $location,
                'provider' => LocationServiceFactory::provider()
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get location by coordinates error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching location'
            ], 500);
        }
    }

    /**
     * Check if location is within service area
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkServiceArea(Request $request)
    {
        try {
            $request->validate([
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
            ]);

            $latitude = $request->input('latitude');
            $longitude = $request->input('longitude');

            $isWithinArea = $this->locationService->isWithinServiceArea($latitude, $longitude);

            return response()->json([
                'success' => true,
                'data' => [
                    'is_within_service_area' => $isWithinArea,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                ],
                'message' => $isWithinArea ? 'Location is within service area' : 'Location is outside service area'
            ], 200);
        } catch (\Exception $e) {
            Log::error('Check service area error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error checking service area'
            ], 500);
        }
    }

    /**
     * Get all service areas
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getServiceAreas()
    {
        try {
            $areas = $this->locationService->getServiceAreas();

            return response()->json([
                'success' => true,
                'data' => $areas
            ], 200);
        } catch (\Exception $e) {
            Log::error('Get service areas error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching service areas'
            ], 500);
        }
    }
}
