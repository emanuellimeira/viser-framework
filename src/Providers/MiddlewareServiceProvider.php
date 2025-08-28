<?php

namespace Viser\Providers;

use Illuminate\Support\ServiceProvider;
use Viser\Application;
use Viser\Middleware\MiddlewareManager;

/**
 * Service provider for middleware registration.
 */
class MiddlewareServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MiddlewareManager::class, function ($app) {
            return $app->getMiddlewareManager();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadGlobalMiddleware();
    }

    /**
     * Load global middleware from configuration.
     */
    protected function loadGlobalMiddleware(): void
    {
        $middlewareConfig = $this->getMiddlewareConfig();
        
        if (isset($middlewareConfig['global']) && is_array($middlewareConfig['global'])) {
            /** @var Application $app */
            $app = $this->app;
            
            foreach ($middlewareConfig['global'] as $middleware) {
                $app->addMiddleware($middleware);
            }
        }
    }

    /**
     * Get middleware configuration.
     */
    protected function getMiddlewareConfig(): array
    {
        $configPath = $this->app->basePath('config/middleware.php');
        
        if (file_exists($configPath)) {
            return require $configPath;
        }
        
        return [];
    }
}