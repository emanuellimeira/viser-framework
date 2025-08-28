<?php

use Viser\Http\Router;
use App\Controllers\UserController;
use App\Controllers\HomeController;

/** @var Router $router */

// Basic routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [HomeController::class, 'about']);
$router->get('/sobre', [HomeController::class, 'about']);

$router->get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => date('Y-m-d H:i:s'),
        'uptime' => 'running'
    ]);
});

// Example API routes
$router->group(['prefix' => 'api/v1'], function (Router $router) {
    
    // User routes with ORM examples
    $router->get('/users', [UserController::class, 'index']);
    $router->get('/users/active', [UserController::class, 'active']);
    $router->get('/users/search', [UserController::class, 'search']);
    $router->get('/users/{id}', [UserController::class, 'show']);
    $router->post('/users', [UserController::class, 'store']);
    $router->put('/users/{id}', [UserController::class, 'update']);
    $router->delete('/users/{id}', [UserController::class, 'destroy']);
    
});

// Example with middleware (when implemented)
$router->get('/protected', function () {
    return response()->json(['message' => 'This is a protected route']);
})->middleware('auth');

// Handle Vite development server routes
$router->get('/@vite/{path:.*}', function () {
    return response()->json([
        'error' => 'Vite development server not running',
        'message' => 'This route is for Vite development assets. Start Vite dev server if needed.'
    ], 404);
});

// Example with controller (when implemented)
// $router->get('/dashboard', 'DashboardController@index');
// $router->resource('posts', 'PostController');