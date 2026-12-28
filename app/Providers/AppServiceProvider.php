<?php

namespace App\Providers;

use App\Listeners\MergeGuestData;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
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
        // Force HTTPS in production (required behind Render's reverse proxy)
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Inertia pages consume resources as plain arrays. Without this, single
        // resources and non-paginated collections are nested under a "data" key,
        // which the Vue components do not expect.
        JsonResource::withoutWrapping();

        // Fold a guest's cart and wishlist into their account when they sign in.
        Event::listen(Login::class, MergeGuestData::class);
    }
}
