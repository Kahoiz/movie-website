<?php

namespace App\Providers;

use App\Services\MovieClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MovieClient::class, function () {
            return new MovieClient(
                baseUrl: config('services.tmdb.url'),
                apiKey: config('services.tmdb.api_key'),
                token: config('services.tmdb.token')
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
