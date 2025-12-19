<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\OrderMatchingService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(OrderMatchingService::class, function ($app) {
            return new OrderMatchingService();
        });
    }

    public function boot(): void
    {
        //
    }
}

