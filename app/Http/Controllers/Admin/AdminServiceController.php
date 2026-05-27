<?php

namespace App\Http\Controllers\Admin;

use App\Models\Service;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminServiceController extends Controller
{
    /**
     * GET /api/admin/services
     * List all services with optional filters
     */
    public function index(Request $request)
    {
        $query = Service::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('category', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $query->orderBy('created_at', 'desc');

        $page     = (int) $request->query('page', 1);
        $services = $query->paginate(20, ['*'], 'page', $page);

        return response()->json([
            'success' => true,
            'data' => $services->map(fn($s) => $this->formatService($s)),
            'pagination' => [
                'total'        => $services->total(),
                'current_page' => $services->currentPage(),
                'per_page'     => $services->perPage(),
                'last_page'    => $services->lastPage(),
            ],
        ], 200);
    }

    /**
     * POST /api/admin/services
     * Create a new service
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:255',
            'category'          => 'required|string|max:255',
            'description'       => 'nullable|string',
            'price'             => 'required|numeric|min:0',
            'duration'          => 'required|integer|min:1',
            'duration_min'      => 'nullable|integer|min:1',
            'duration_max'      => 'nullable|integer|min:1',
            'duration_step'     => 'nullable|integer|min:1',
            'duration_unit'     => 'nullable|string|max:50',
            'image'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active'         => 'nullable|boolean',
            'includes'          => 'nullable|array',
            'includes.*'        => 'string',
            'does_not_include'  => 'nullable|array',
            'does_not_include.*'=> 'string',
            'how_its_done'      => 'nullable|array',
            'how_its_done.*'    => 'string',
        ]);

        $imageUrl = null;
        if ($request->hasFile('image')) {
            // Store into public/storage/ — real folder Apache serves directly on cPanel
            $path = $request->file('image')->store('services', 'public_storage');
            $imageUrl = url('public/storage/' . $path);
        }

        $service = Service::create([
            'name'             => $validated['name'],
            'category'         => $validated['category'],
            'description'      => $validated['description'] ?? null,
            'price'            => $validated['price'],
            'duration'         => $validated['duration'],
            'duration_min'     => $validated['duration_min'] ?? 30,
            'duration_max'     => $validated['duration_max'] ?? 360,
            'duration_step'    => $validated['duration_step'] ?? 30,
            'duration_unit'    => $validated['duration_unit'] ?? 'Minutes',
            'image_url'        => $imageUrl,
            'is_active'        => $validated['is_active'] ?? true,
            'includes'         => $validated['includes'] ?? [],
            'does_not_include' => $validated['does_not_include'] ?? [],
            'how_its_done'     => $validated['how_its_done'] ?? [],
            'rating'           => 0,
            'reviews_count'    => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Service created successfully.',
            'data'    => $this->formatService($service),
        ], 201);
    }

    /**
     * GET /api/admin/services/{id}
     * Get single service details
     */
    public function show($id)
    {
        $service = Service::find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatService($service),
        ], 200);
    }

    /**
     * PUT /api/admin/services/{id}
     * Update a service
     */
    public function update(Request $request, $id)
    {
        $service = Service::find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found.'], 404);
        }

        $validated = $request->validate([
            'name'              => 'sometimes|string|max:255',
            'category'          => 'sometimes|string|max:255',
            'description'       => 'nullable|string',
            'price'             => 'sometimes|numeric|min:0',
            'duration'          => 'sometimes|integer|min:1',
            'duration_min'      => 'nullable|integer|min:1',
            'duration_max'      => 'nullable|integer|min:1',
            'duration_step'     => 'nullable|integer|min:1',
            'duration_unit'     => 'nullable|string|max:50',
            'image'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'is_active'         => 'nullable|boolean',
            'includes'          => 'nullable|array',
            'includes.*'        => 'string',
            'does_not_include'  => 'nullable|array',
            'does_not_include.*'=> 'string',
            'how_its_done'      => 'nullable|array',
            'how_its_done.*'    => 'string',
        ]);

        if ($request->hasFile('image')) {
            // Store directly in public/uploads/ — no symlink required on cPanel
            $path = $request->file('image')->store('services', 'uploads');
            $validated['image_url'] = url('uploads/' . $path);
        }

        unset($validated['image']);
        $service->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Service updated successfully.',
            'data'    => $this->formatService($service->fresh()),
        ], 200);
    }

    /**
     * PUT /api/admin/services/{id}/toggle-status
     * Toggle active/inactive status
     */
    public function toggleStatus($id)
    {
        $service = Service::find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found.'], 404);
        }

        $service->update(['is_active' => !$service->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Service status updated.',
            'data'    => [
                'id'        => $service->id,
                'is_active' => $service->is_active,
                'status'    => $service->is_active ? 'active' : 'inactive',
            ],
        ], 200);
    }

    /**
     * DELETE /api/admin/services/{id}
     * Delete a service
     */
    public function destroy($id)
    {
        $service = Service::find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Service not found.'], 404);
        }

        $service->delete();

        return response()->json([
            'success' => true,
            'message' => 'Service deleted successfully.',
        ], 200);
    }

    /**
     * Format service for API response
     */
    private function formatService(Service $service): array
    {
        $imageUrl = $service->image_url;
        if (!empty($imageUrl) && !str_starts_with($imageUrl, 'http://') && !str_starts_with($imageUrl, 'https://')) {
            $imageUrl = url(ltrim($imageUrl, '/'));
        }

        return [
            'id'               => $service->id,
            'name'             => $service->name,
            'category'         => $service->category,
            'description'      => $service->description,
            'price'            => $service->price,
            'duration'         => $service->duration,
            'duration_min'     => $service->duration_min ?? 30,
            'duration_max'     => $service->duration_max ?? 360,
            'duration_step'    => $service->duration_step ?? 30,
            'duration_unit'    => $service->duration_unit ?? 'Minutes',
            'image_url'        => $imageUrl,
            'image'            => $imageUrl,
            'is_active'        => $service->is_active,
            'status'           => $service->is_active ? 'active' : 'inactive',
            'rating'           => $service->rating,
            'reviews_count'    => $service->reviews_count,
            'includes'         => $service->includes ?? [],
            'does_not_include' => $service->does_not_include ?? [],
            'how_its_done'     => $service->how_its_done ?? [],
            'created_at'       => $service->created_at?->format('Y-m-d H:i:s'),
            'updated_at'       => $service->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
