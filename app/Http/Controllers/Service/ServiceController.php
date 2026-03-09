<?php

namespace App\Http\Controllers\Service;

use App\Models\Service;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $query = Service::where('is_active', true);

        // Filter by category if provided
        if ($request->has('category')) {
            $query->where('category', $request->query('category'));
        }

        // Pagination
        $limit = $request->query('limit', 10);
        $page = $request->query('page', 1);

        $services = $query->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $services->items(),
            'pagination' => [
                'from' => $services->firstItem(),
                'to' => $services->lastItem(),
                'total' => $services->total(),
                'per_page' => $services->perPage(),
                'current_page' => $services->currentPage(),
                'last_page' => $services->lastPage()
            ]
        ], 200);
    }

    public function show($service_id)
    {
        $service = Service::where('id', $service_id)->where('is_active', true)->first();

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $service->id,
                'name' => $service->name,
                'category' => $service->category,
                'description' => $service->description ?? null,
                'price' => $service->price,
                'rating' => $service->rating ?? 0,
                'reviews_count' => $service->reviews_count ?? 0,
                'duration' => $service->duration ?? 60,
                'image_url' => $service->image_url ?? null,
                'is_active' => $service->is_active,
                'includes' => $service->includes ?? [],
                'does_not_include' => $service->does_not_include ?? [],
                'how_its_done' => $service->how_its_done ?? [],
                'durations' => [
                    [
                        'duration' => '0.5 hr',
                        'duration_minutes' => 30,
                        'price' => round($service->price * 0.5, 2)
                    ],
                    [
                        'duration' => '1 hr',
                        'duration_minutes' => 60,
                        'price' => $service->price
                    ],
                    [
                        'duration' => '1.5 hr',
                        'duration_minutes' => 90,
                        'price' => round($service->price * 1.5, 2)
                    ],
                    [
                        'duration' => '2 hr',
                        'duration_minutes' => 120,
                        'price' => round($service->price * 2, 2)
                    ]
                ],
                'created_at' => $service->created_at,
                'updated_at' => $service->updated_at
            ]
        ], 200);
    }

    /**
     * Get service durations with pricing
     * 
     * @param int $service_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function durations($service_id)
    {
        $service = Service::where('id', $service_id)->where('is_active', true)->first();

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'Service not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'service_id' => $service->id,
                'service_name' => $service->name,
                'base_price' => $service->price,
                'durations' => [
                    [
                        'duration' => '0.5 hr',
                        'duration_minutes' => 30,
                        'price' => round($service->price * 0.5, 2),
                        'price_discount' => round($service->price * 0.5, 2)
                    ],
                    [
                        'duration' => '1 hr',
                        'duration_minutes' => 60,
                        'price' => $service->price,
                        'price_discount' => $service->price
                    ],
                    [
                        'duration' => '1.5 hr',
                        'duration_minutes' => 90,
                        'price' => round($service->price * 1.5, 2),
                        'price_discount' => round($service->price * 1.4, 2) // 7% discount
                    ],
                    [
                        'duration' => '2 hr',
                        'duration_minutes' => 120,
                        'price' => round($service->price * 2, 2),
                        'price_discount' => round($service->price * 1.8, 2) // 10% discount
                    ]
                ]
            ]
        ], 200);
    }
}
