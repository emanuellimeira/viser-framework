<?php

namespace Viser\Middleware;

use Viser\Http\Request;
use Viser\Http\Response;

/**
 * Interface for middleware components.
 */
interface MiddlewareInterface
{
    /**
     * Handle the request and return a response or pass to next middleware.
     *
     * @param Request $request
     * @param callable $next
     * @return Response
     */
    public function handle(Request $request, callable $next): Response;
}