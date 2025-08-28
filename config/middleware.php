<?php

/**
 * Middleware configuration for Viser Framework.
 * 
 * This file demonstrates how to configure and use middlewares
 * in your Viser application.
 */

use Viser\Middleware\CorsMiddleware;
use Viser\Middleware\CsrfMiddleware;
use Viser\Middleware\AuthMiddleware;
use Viser\Middleware\RateLimitMiddleware;
use Viser\Security\CsrfTokenManager;

return [
    
    /*
    |--------------------------------------------------------------------------
    | Global Middleware
    |--------------------------------------------------------------------------
    |
    | These middlewares are run during every request to your application.
    |
    */
    
    'global' => [
        // CORS middleware for API requests
        new CorsMiddleware([
            'allowed_origins' => ['*'],
            'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
            'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With', 'X-CSRF-TOKEN'],
            'allow_credentials' => true,
            'max_age' => 86400
        ]),
        
        // Rate limiting middleware
        new RateLimitMiddleware(60, 1), // 60 requests per minute
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Route Middleware
    |--------------------------------------------------------------------------
    |
    | These middlewares may be assigned to groups or used individually.
    |
    */
    
    'route' => [
        'auth' => new AuthMiddleware('/login'),
        'csrf' => new CsrfMiddleware(new CsrfTokenManager()),
        'api.rate' => new RateLimitMiddleware(100, 1), // 100 requests per minute for API
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Middleware Groups
    |--------------------------------------------------------------------------
    |
    | Here you may define groups of middleware that can be applied together.
    |
    */
    
    'groups' => [
        'web' => [
            'csrf',
        ],
        
        'api' => [
            'api.rate',
        ],
        
        'auth' => [
            'auth',
            'csrf',
        ],
    ],
];