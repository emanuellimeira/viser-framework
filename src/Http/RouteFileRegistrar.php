<?php

namespace Viser\Http;

class RouteFileRegistrar
{
    /**
     * The router instance.
     */
    protected Router $router;

    /**
     * Create a new route file registrar instance.
     */
    public function __construct(Router $router)
    {
        $this->router = $router;
    }

    /**
     * Require the given routes file.
     */
    public function register(string $routes): void
    {
        $router = $this->router;
        
        if (file_exists($routes)) {
            require $routes;
        }
    }
}