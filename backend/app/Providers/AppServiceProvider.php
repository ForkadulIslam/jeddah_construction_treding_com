<?php

namespace App\Providers;

use App\Contracts\ZatcaProcessorInterface;
use App\Services\ZatcaStubService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ZatcaProcessorInterface::class, ZatcaStubService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
