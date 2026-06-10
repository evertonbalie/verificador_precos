<?php

namespace App\Providers;

use App\Services\Scraping\NaturaScrapingService;
use App\Services\Scraping\ScrapingServiceInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ScrapingServiceInterface::class, NaturaScrapingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
