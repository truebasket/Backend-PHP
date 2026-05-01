<?php

use App\Events\WebsocketTestEvent;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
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

    return view('websocket-test', [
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
