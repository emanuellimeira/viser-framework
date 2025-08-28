<?php

namespace Viser\Providers;

use Illuminate\Support\ServiceProvider;
use Viser\Database\DatabaseManager;

class DatabaseServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->singleton('db', function ($app) {
            return new DatabaseManager($app);
        });

        $this->app->alias('db', DatabaseManager::class);
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        //
    }
}