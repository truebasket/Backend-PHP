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
            'data' => $services->map(function ($s) use ($request) {
                $image = $this->buildImagePayload($request, $s->image_url);

                return [
                    'id'            => $s->id,
                    'name'          => $s->name,
                    'category'      => $s->category,
                    'description'   => $s->description,
                    'price'         => $s->price,
                    'rating'        => $s->rating ?? 0,
                    'reviews_count' => $s->reviews_count ?? 0,
                    'duration'      => $s->duration ?? 60,
                    'duration_min'  => $s->duration_min ?? 30,
                    'duration_max'  => $s->duration_max ?? 360,
                    'duration_step' => $s->duration_step ?? 30,
                    'duration_unit' => $s->duration_unit ?? 'Minutes',
                    'image_url'     => $image['image_url'],
                    'image'         => $image['image'],
                    'is_active'     => $s->is_active,
                ];
            }),
            'pagination' => [
                'from'         => $services->firstItem(),
                'to'           => $services->lastItem(),
                'total'        => $services->total(),
                'per_page'     => $services->perPage(),
                'current_page' => $services->currentPage(),
                'last_page'    => $services->lastPage()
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

        $min  = $service->duration_min  ?? 30;
        $max  = $service->duration_max  ?? 360;
        $step = $service->duration_step ?? 30;
        $unit = $service->duration_unit ?? 'Minutes';
        $base = $service->duration      ?? 60;

        // Build duration options dynamically from min/max/step
        $durations = [];
        for ($d = $min; $d <= $max; $d += $step) {
            $multiplier  = $d / $base;
            $durations[] = [
                'duration'         => $d >= 60 ? ($d / 60) . ' hr' : $d . ' min',
                'duration_minutes' => $d,
                'price'            => round($service->price * $multiplier, 2),
            ];
        }

        $image = $this->buildImagePayload(request(), $service->image_url);

        return response()->json([
            'success' => true,
            'data' => [
                'id'               => $service->id,
                'name'             => $service->name,
                'category'         => $service->category,
                'description'      => $service->description ?? null,
                'price'            => $service->price,
                'rating'           => $service->rating ?? 0,
                'reviews_count'    => $service->reviews_count ?? 0,
                'duration'         => $base,
                'duration_min'     => $min,
                'duration_max'     => $max,
                'duration_step'    => $step,
                'duration_unit'    => $unit,
                'image_url'        => $image['image_url'],
                'image'            => $image['image'],
                'is_active'        => $service->is_active,
                'includes'         => $service->includes ?? [],
                'does_not_include' => $service->does_not_include ?? [],
                'how_its_done'     => $service->how_its_done ?? [],
                'durations'        => $durations,
                'created_at'       => $service->created_at,
                'updated_at'       => $service->updated_at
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

        $min  = $service->duration_min  ?? 30;
        $max  = $service->duration_max  ?? 360;
        $step = $service->duration_step ?? 30;
        $unit = $service->duration_unit ?? 'Minutes';
        $base = $service->duration      ?? 60;

        $durations = [];
        for ($d = $min; $d <= $max; $d += $step) {
            $multiplier  = $d / $base;
            $durations[] = [
                'duration'         => $d >= 60 ? ($d / 60) . ' hr' : $d . ' min',
                'duration_minutes' => $d,
                'price'            => round($service->price * $multiplier, 2),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'service_id'    => $service->id,
                'service_name'  => $service->name,
                'base_price'    => $service->price,
                'base_duration' => $base,
                'duration_min'  => $min,
                'duration_max'  => $max,
                'duration_step' => $step,
                'duration_unit' => $unit,
                'durations'     => $durations,
            ]
        ], 200);
    }

    private function normalizeServiceImagePath(?string $imageUrl): ?string
    {
        if (empty($imageUrl)) {
            return null;
        }

        $value = trim($imageUrl);

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            $path = parse_url($value, PHP_URL_PATH);
            $value = is_string($path) ? $path : $value;
        }

        $value = ltrim($value, '/');

        if (str_starts_with($value, 'storage/')) {
            return $value;
        }

        if (str_starts_with($value, 'services/')) {
            return 'storage/' . $value;
        }

        return $value;
    }

    private function buildImagePayload(Request $request, ?string $imageUrl): array
    {
        $normalized = $this->normalizeServiceImagePath($imageUrl);

        if (empty($normalized)) {
            return [
                'image_url' => null,
                'image' => null,
            ];
        }

        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return [
                'image_url' => $normalized,
                'image' => $normalized,
            ];
        }

        $absolute = rtrim($request->getSchemeAndHttpHost(), '/') . '/' . ltrim($normalized, '/');

        return [
            'image_url' => $normalized,
            'image' => $absolute,
        ];
    }
}
