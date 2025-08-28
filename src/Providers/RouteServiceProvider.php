<?php

namespace Viser\Providers;

use Viser\Http\Router;
use Viser\Http\Request;
use Viser\Http\Response;
use Viser\Http\RouteCollection;
use Illuminate\Support\ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->registerRouter();
        $this->registerRequest();
        $this->registerResponse();
    }

    /**
     * Register the router instance.
     */
    protected function registerRouter(): void
    {
        $this->app->singleton('router', function ($app) {
            return new Router($app);
        });

        $this->app->alias('router', Router::class);
    }

    /**
     * Register the request instance.
     */
    protected function registerRequest(): void
    {
        $this->app->singleton('request', function () {
            return Request::capture();
        });

        $this->app->alias('request', Request::class);
    }

    /**
     * Register the response instance.
     */
    protected function registerResponse(): void
    {
        $this->app->bind('response', function () {
            return new Response();
        });

        $this->app->alias('response', Response::class);
    }

    /**
     * Bootstrap the application services.
     */
    public function boot(): void
    {
        //
    }
}