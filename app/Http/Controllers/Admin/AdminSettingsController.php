<?php

namespace App\Http\Controllers\Admin;

use App\Models\PlatformSettings;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AdminSettingsController extends Controller
{
    /**
     * GET /api/admin/settings
     */
    public function index()
    {
        $settings = PlatformSettings::all();

        $settingsArray = [];
        foreach ($settings as $setting) {
            $settingsArray[$setting->key] = $setting->value;
        }

        return response()->json([
            'success' => true,
            'data' => $settingsArray
        ], 200);
    }

    /**
     * GET /api/admin/settings/{key}
     */
    public function show($key)
    {
        $setting = PlatformSettings::where('key', $key)->firstOrFail();

        return response()->json([
            'success' => true,
            'data' => [
                'key' => $setting->key,
                'value' => $setting->value,
                'description' => $setting->description,
            ]
        ], 200);
    }

    /**
     * PUT /api/admin/settings/{key}
     */
    public function update(Request $request, $key)
    {
        $validated = $request->validate([
            'value' => 'required',
        ]);

        $setting = PlatformSettings::where('key', $key)->first();

        if (!$setting) {
            $setting = PlatformSettings::create([
                'key' => $key,
                'value' => $validated['value'],
            ]);
        } else {
            $setting->update([
                'value' => $validated['value'],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'key' => $setting->key,
                'value' => $setting->value,
            ]
        ], 200);
    }

    /**
     * POST /api/admin/settings/bulk-update
     */
    public function bulkUpdate(Request $request)
    {
        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.key' => 'required|string',
            'settings.*.value' => 'required',
        ]);

        foreach ($validated['settings'] as $item) {
            PlatformSettings::updateOrCreate(
                ['key' => $item['key']],
                ['value' => $item['value']]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully',
        ], 200);
    }

    /**
     * DELETE /api/admin/settings/{key}
     */
    public function destroy($key)
    {
        PlatformSettings::where('key', $key)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Setting deleted successfully'
        ], 200);
    }

    /**
     * GET /api/admin/settings/cache-control
     */
    public function cacheStatus()
    {
        $cacheSize = 0; // Placeholder - implement based on actual cache

        return response()->json([
            'success' => true,
            'data' => [
                'cache_status' => 'active',
                'cache_size_mb' => $cacheSize,
                'last_cleared_at' => null,
            ]
        ], 200);
    }
}
