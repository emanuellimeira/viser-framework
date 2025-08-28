<?php

namespace Viser\Middleware;

use Viser\Http\Request;
use Viser\Http\Response;
use Viser\Security\CsrfTokenManager;

/**
 * CSRF protection middleware.
 */
class CsrfMiddleware implements MiddlewareInterface
{
    private CsrfTokenManager $tokenManager;
    private array $excludedRoutes;

    public function __construct(CsrfTokenManager $tokenManager, array $excludedRoutes = [])
    {
        $this->tokenManager = $tokenManager;
        $this->excludedRoutes = $excludedRoutes;
    }

    /**
     * Handle CSRF protection.
     *
     * @param Request $request
     * @param callable $next
     * @return Response
     */
    public function handle(Request $request, callable $next): Response
    {
        // Skip CSRF check for GET, HEAD, OPTIONS requests
        if (in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS'])) {
            return $next($request);
        }

        // Skip CSRF check for excluded routes
        $path = $request->path();
        foreach ($this->excludedRoutes as $excludedRoute) {
            if (fnmatch($excludedRoute, $path)) {
                return $next($request);
            }
        }

        // Verify CSRF token
        $token = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
        
        if (!$token || !$this->tokenManager->validateToken($token)) {
            return new Response('CSRF token mismatch', 419);
        }

        return $next($request);
    }
}