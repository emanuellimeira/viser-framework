<?php

namespace Viser\Middleware;

use Viser\Http\Request;
use Viser\Http\Response;

/**
 * CORS (Cross-Origin Resource Sharing) middleware.
 */
class CorsMiddleware implements MiddlewareInterface
{
    private array $allowedOrigins;
    private array $allowedMethods;
    private array $allowedHeaders;
    private array $exposedHeaders;
    private bool $allowCredentials;
    private int $maxAge;

    public function __construct(array $config = [])
    {
        $this->allowedOrigins = $config['allowed_origins'] ?? ['*'];
        $this->allowedMethods = $config['allowed_methods'] ?? ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'];
        $this->allowedHeaders = $config['allowed_headers'] ?? ['Content-Type', 'Authorization', 'X-Requested-With'];
        $this->exposedHeaders = $config['exposed_headers'] ?? [];
        $this->allowCredentials = $config['allow_credentials'] ?? false;
        $this->maxAge = $config['max_age'] ?? 86400; // 24 hours
    }

    /**
     * Handle CORS headers.
     *
     * @param Request $request
     * @param callable $next
     * @return Response
     */
    public function handle(Request $request, callable $next): Response
    {
        // Handle preflight OPTIONS request
        if ($request->getMethod() === 'OPTIONS') {
            return $this->handlePreflightRequest($request);
        }

        $response = $next($request);
        
        return $this->addCorsHeaders($request, $response);
    }

    /**
     * Handle preflight OPTIONS request.
     *
     * @param Request $request
     * @return Response
     */
    private function handlePreflightRequest(Request $request): Response
    {
        $response = new Response('', 200);
        
        return $this->addCorsHeaders($request, $response);
    }

    /**
     * Add CORS headers to response.
     *
     * @param Request $request
     * @param Response $response
     * @return Response
     */
    private function addCorsHeaders(Request $request, Response $response): Response
    {
        $origin = $request->header('Origin');
        
        // Check if origin is allowed
        if ($this->isOriginAllowed($origin)) {
            $response->setHeader('Access-Control-Allow-Origin', $origin ?: '*');
        }

        // Set allowed methods
        $response->setHeader('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods));

        // Set allowed headers
        if (!empty($this->allowedHeaders)) {
            $response->setHeader('Access-Control-Allow-Headers', implode(', ', $this->allowedHeaders));
        }

        // Set exposed headers
        if (!empty($this->exposedHeaders)) {
            $response->setHeader('Access-Control-Expose-Headers', implode(', ', $this->exposedHeaders));
        }

        // Set credentials
        if ($this->allowCredentials) {
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
        }

        // Set max age for preflight cache
        $response->setHeader('Access-Control-Max-Age', (string) $this->maxAge);

        return $response;
    }

    /**
     * Check if the origin is allowed.
     *
     * @param string|null $origin
     * @return bool
     */
    private function isOriginAllowed(?string $origin): bool
    {
        if (in_array('*', $this->allowedOrigins)) {
            return true;
        }

        if (!$origin) {
            return false;
        }

        foreach ($this->allowedOrigins as $allowedOrigin) {
            if (fnmatch($allowedOrigin, $origin)) {
                return true;
            }
        }

        return false;
    }
}