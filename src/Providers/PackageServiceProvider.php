<?php

namespace Viser\Providers;

use Illuminate\Support\ServiceProvider;
use Viser\Packages\PackageManager;

class PackageServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton('packages', function ($app) {
            return new PackageManager($app);
        });

        $this->app->alias('packages', PackageManager::class);
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        //
    }
}