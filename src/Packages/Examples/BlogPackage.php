<?php

namespace Viser\Packages\Examples;

use Viser\Packages\AbstractPackage;

/**
 * Example Blog Package for demonstration.
 */
class BlogPackage extends AbstractPackage
{
    /**
     * Get the package name.
     */
    public function getName(): string
    {
        return 'blog';
    }

    /**
     * Get the package version.
     */
    public function getVersion(): string
    {
        return '1.0.0';
    }

    /**
     * Get the package description.
     */
    public function getDescription(): string
    {
        return 'A simple blog package with posts and comments functionality';
    }

    /**
     * Get package dependencies.
     */
    public function getDependencies(): array
    {
        return []; // No dependencies for this example
    }

    /**
     * Register the package services.
     */
    public function register(): void
    {
        // Register blog services in the container
        $this->app->singleton('blog.post.service', function($app) {
            return new \Viser\Packages\Examples\Services\PostService($app['db']);
        });

        $this->app->singleton('blog.comment.service', function($app) {
            return new \Viser\Packages\Examples\Services\CommentService($app['db']);
        });
    }

    /**
     * Boot the package services.
     */
    public function boot(): void
    {
        // Register routes
        $this->registerBlogRoutes();

        // Publish assets if needed
        $this->publishBlogAssets();
    }

    /**
     * Register blog routes.
     */
    protected function registerBlogRoutes(): void
    {
        $router = $this->app['router'];

        // Blog routes group
        $router->group(['prefix' => '/blog'], function($router) {
            // Posts routes
            $router->get('/', [\Viser\Packages\Examples\Controllers\BlogController::class, 'index']);
            $router->get('/posts', [\Viser\Packages\Examples\Controllers\PostController::class, 'index']);
            $router->get('/posts/{id}', [\Viser\Packages\Examples\Controllers\PostController::class, 'show']);
            $router->post('/posts', [\Viser\Packages\Examples\Controllers\PostController::class, 'store']);
            $router->put('/posts/{id}', [\Viser\Packages\Examples\Controllers\PostController::class, 'update']);
            $router->delete('/posts/{id}', [\Viser\Packages\Examples\Controllers\PostController::class, 'destroy']);

            // Comments routes
            $router->get('/posts/{postId}/comments', [\Viser\Packages\Examples\Controllers\CommentController::class, 'index']);
            $router->post('/posts/{postId}/comments', [\Viser\Packages\Examples\Controllers\CommentController::class, 'store']);
            $router->delete('/comments/{id}', [\Viser\Packages\Examples\Controllers\CommentController::class, 'destroy']);
        });
    }

    /**
     * Publish blog assets.
     */
    protected function publishBlogAssets(): void
    {
        $sourcePath = __DIR__ . '/assets';
        $destinationPath = $this->app->basePath('public/packages/blog');

        if (is_dir($sourcePath)) {
            $this->publishAssets($sourcePath, $destinationPath);
        }
    }
}