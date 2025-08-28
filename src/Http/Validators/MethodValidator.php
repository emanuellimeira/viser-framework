<?php

namespace Viser\Http\Validators;

use Viser\Http\Request;
use Viser\Http\Route;

class MethodValidator implements ValidatorInterface
{
    /**
     * Validate a given rule against a route and request.
     */
    public function matches(Route $route, Request $request): bool
    {
        return in_array($request->getMethod(), $route->methods());
    }
}