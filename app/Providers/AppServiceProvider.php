<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Private channel auth for Reverb / Pusher protocol (Flutter, SPA, test page).
        Broadcast::routes([
            'middleware' => ['verify.user_or_partner.token'],
        ]);

        require base_path('routes/channels.php');
    }
}
