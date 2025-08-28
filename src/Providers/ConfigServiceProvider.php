<?php

namespace Viser\Providers;

use Illuminate\Support\ServiceProvider;
use Viser\Config\ConfigManager;

class ConfigServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton('config', function ($app) {
            return new ConfigManager($app);
        });

        $this->app->alias('config', ConfigManager::class);
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        //
    }
}