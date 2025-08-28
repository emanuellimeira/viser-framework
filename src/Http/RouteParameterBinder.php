<?php

namespace Viser\Http;

use Illuminate\Support\Arr;

class RouteParameterBinder
{
    /**
     * The route instance.
     */
    protected Route $route;

    /**
     * Create a new Route parameter binder instance.
     */
    public function __construct(Route $route)
    {
        $this->route = $route;
    }

    /**
     * Get the parameters for the route.
     */
    public function parameters(Request $request): array
    {
        $parameters = $this->bindPathParameters($request);

        if (!is_null($this->route->compiled->getHostRegex())) {
            $parameters = $this->bindHostParameters(
                $request, $parameters
            );
        }

        return $this->replaceDefaults($parameters);
    }

    /**
     * Get the parameter matches for the path portion of the URI.
     */
    protected function bindPathParameters(Request $request): array
    {
        $path = '/'.ltrim($request->decodedPath(), '/');

        preg_match($this->route->compiled->getRegex(), $path, $matches);

        return $this->matchToKeys(array_slice($matches, 1));
    }

    /**
     * Extract the parameter list from the host part of the request.
     */
    protected function bindHostParameters(Request $request, array $parameters): array
    {
        preg_match($this->route->compiled->getHostRegex(), $request->getHost(), $matches);

        return array_merge($this->matchToKeys(array_slice($matches, 1)), $parameters);
    }

    /**
     * Combine a set of parameter matches with the route's keys.
     */
    protected function matchToKeys(array $matches): array
    {
        if (empty($parameterNames = $this->route->parameterNames())) {
            return [];
        }

        $parameters = array_intersect_key($matches, array_flip($parameterNames));

        return array_filter($parameters, fn ($value) => is_string($value) && strlen($value) > 0);
    }

    /**
     * Replace null parameters with their defaults.
     */
    protected function replaceDefaults(array $parameters): array
    {
        foreach ($parameters as $key => $value) {
            $parameters[$key] = $value ?? Arr::get($this->route->defaults, $key);
        }

        if (is_array($this->route->defaults)) {
            foreach ($this->route->defaults as $key => $value) {
                if (!isset($parameters[$key])) {
                    $parameters[$key] = $value;
                }
            }
        }

        return $parameters;
    }
}