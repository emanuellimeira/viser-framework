<?php

namespace Viser\Middleware;

use Viser\Http\Request;
use Viser\Http\Response;

/**
 * Manages middleware execution pipeline.
 */
class MiddlewareManager
{
    /**
     * @var array<MiddlewareInterface>
     */
    private array $middlewares = [];

    /**
     * Add middleware to the pipeline.
     *
     * @param MiddlewareInterface $middleware
     * @return self
     */
    public function add(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * Process the request through the middleware pipeline.
     *
     * @param Request $request
     * @param callable $finalHandler
     * @return Response
     */
    public function process(Request $request, callable $finalHandler): Response
    {
        $middlewares = array_reverse($this->middlewares);
        
        $next = $finalHandler;
        
        foreach ($middlewares as $middleware) {
            $next = function (Request $request) use ($middleware, $next) {
                return $middleware->handle($request, $next);
            };
        }
        
        return $next($request);
    }

    /**
     * Get all registered middlewares.
     *
     * @return array<MiddlewareInterface>
     */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    /**
     * Clear all middlewares.
     *
     * @return self
     */
    public function clear(): self
    {
        $this->middlewares = [];
        return $this;
    }
}