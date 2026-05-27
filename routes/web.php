<?php

use App\Events\WebsocketTestEvent;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Serve any file from storage/app/public via PHP — handles all subfolder depths.
// This bypasses the Apache symlink issue on cPanel shared hosting.
// Covers: /storage/services/file.png
//         /storage/profile_photos/27/file.jpg
//         /storage/profile_documents/partners/id_proof/file.pdf
Route::get('/storage/{path}', function ($path) {
    // Block directory traversal attempts
    if (str_contains($path, '..')) {
        abort(403);
    }

    $fullPath = storage_path('app/public/' . $path);

    if (!File::exists($fullPath)) {
        abort(404);
    }

    return response()->file($fullPath);
})->where('path', '.+');

// One-time route to create storage symlink on cPanel
// Visit: http://apipronto.lioraparis.me/create-storage-link
Route::get('/create-storage-link', function () {
    Artisan::call('storage:link');
    return 'Storage link created successfully! Images will now be accessible.';
});

function ensureWebsocketTestIsAllowed(): void
{
    abort_unless(app()->environment('local') || config('app.debug'), 403, 'Websocket test page is only available in local/debug mode.');
}

Route::get('/websocket-test', function () {
    ensureWebsocketTestIsAllowed();

    $defaultChannel = 'backend-' . now()->format('YmdHis');

    $reverbHost = env('REVERB_HOST');
    $reverbPort = env('REVERB_PORT');
    $reverbScheme = env('REVERB_SCHEME');

    $fallbackHost = env('LARAVEL_WEBSOCKETS_HOST', env('PUSHER_HOST', '127.0.0.1'));
    $fallbackPort = env('LARAVEL_WEBSOCKETS_PORT', env('PUSHER_PORT', 6001));
    $fallbackScheme = env('LARAVEL_WEBSOCKETS_SCHEME', env('PUSHER_SCHEME', 'http'));

    // Prefer the URL you opened in the browser (avoids localhost vs 127.0.0.1 CORS / wrong port).
    $appUrl = rtrim(request()->getSchemeAndHttpHost(), '/');

    return view('websocket-test', [
        'appUrl' => $appUrl,
        'defaultChannel' => $defaultChannel,
        'wsConfig' => [
            'app_key' => env('REVERB_APP_KEY', env('LARAVEL_WEBSOCKETS_KEY', env('PUSHER_APP_KEY', ''))),
            'host' => $reverbHost ?: $fallbackHost,
            'port' => $reverbPort ?: $fallbackPort,
            'scheme' => $reverbScheme ?: $fallbackScheme,
        ],
    ]);
})->name('websocket-test.index');

Route::post('/websocket-test/broadcast', function () {
    ensureWebsocketTestIsAllowed();

    $validated = request()->validate([
        'channel' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
        'message' => ['required', 'string', 'max:1000'],
    ]);

    $payload = [
        'message' => $validated['message'],
        'channel' => $validated['channel'],
        'sent_at' => now()->toDateTimeString(),
        'driver' => config('broadcasting.default'),
        'app_name' => config('app.name'),
    ];

    broadcast(new WebsocketTestEvent($validated['channel'], $payload));

    return response()->json([
        'success' => true,
        'message' => 'Broadcast dispatched successfully.',
        'event' => 'backend.test.message',
        'broadcast_channel' => 'ws-test.' . $validated['channel'],
        'payload' => $payload,
    ]);
})->name('websocket-test.broadcast');
