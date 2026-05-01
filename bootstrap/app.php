<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias the custom middleware for API token verification
        $middleware->alias([
            'verify.api.token' => \App\Http\Middleware\VerifyApiToken::class,
            'verify.partner.token' => \App\Http\Middleware\VerifyPartnerToken::class,
            'verify.user_or_partner.token' => \App\Http\Middleware\VerifyUserOrPartnerToken::class,
            'AdminTokenAuth' => \App\Http\Middleware\AdminTokenAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
