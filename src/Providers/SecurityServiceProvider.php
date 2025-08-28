<?php

namespace Viser\Providers;

use Illuminate\Support\ServiceProvider;
use Viser\Security\SecurityManager;

class SecurityServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton('security', function ($app) {
            return new SecurityManager($app);
        });

        $this->app->alias('security', SecurityManager::class);
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        // Bootstrap security only for web requests
        if (php_sapi_name() !== 'cli') {
            $this->app['security']->bootstrap();
        }
    }
}