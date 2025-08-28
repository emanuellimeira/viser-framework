<?php

namespace Viser\Http;

use Countable;
use ArrayIterator;
use IteratorAggregate;
use Illuminate\Support\Arr;

class RouteCollection implements Countable, IteratorAggregate
{
    /**
     * An array of the routes keyed by method.
     */
    protected array $routes = [];

    /**
     * An flattened array of all of the routes.
     */
    protected array $allRoutes = [];

    /**
     * A look-up table of routes by their names.
     */
    protected array $nameList = [];

    /**
     * A look-up table of routes by controller action.
     */
    protected array $actionList = [];

    /**
     * Add a Route instance to the collection.
     */
    public function add(Route $route): Route
    {
        $this->addToCollections($route);

        $this->addLookups($route);

        return $route;
    }

    /**
     * Add the given route to the arrays of routes.
     */
    protected function addToCollections(Route $route): void
    {
        $domainAndUri = $route->getDomain().$route->getUri();

        foreach ($route->methods() as $method) {
            $this->routes[$method][$domainAndUri] = $route;
        }

        $this->allRoutes[$method.$domainAndUri] = $route;
    }

    /**
     * Add the route to any look-up tables if necessary.
     */
    protected function addLookups(Route $route): void
    {
        $action = $route->getAction();

        if (isset($action['as'])) {
            $this->nameList[$action['as']] = $route;
        }

        if (isset($action['controller'])) {
            $this->addToActionList($action, $route);
        }
    }

    /**
     * Add a route to the controller action dictionary.
     */
    protected function addToActionList(array $action, Route $route): void
    {
        $this->actionList[trim($action['controller'], '\\')] = $route;
    }

    /**
     * Refresh the name look-up table.
     */
    public function refreshNameLookups(): void
    {
        $this->nameList = [];

        foreach ($this->allRoutes as $route) {
            if ($route->getName()) {
                $this->nameList[$route->getName()] = $route;
            }
        }
    }

    /**
     * Refresh the action look-up table.
     */
    public function refreshActionLookups(): void
    {
        $this->actionList = [];

        foreach ($this->allRoutes as $route) {
            if (isset($route->getAction()['controller'])) {
                $this->addToActionList($route->getAction(), $route);
            }
        }
    }

    /**
     * Find the first route matching a given request.
     */
    public function match(Request $request): Route
    {
        $routes = $this->get($request->getMethod());

        $route = $this->matchAgainstRoutes($routes, $request);

        return $this->handleMatchedRoute($request, $route);
    }

    /**
     * Determine if a route in the array matches the request.
     */
    protected function matchAgainstRoutes(array $routes, Request $request, bool $includingMethod = true): ?Route
    {
        foreach ($routes as $route) {
            if ($route->matches($request, $includingMethod)) {
                return $route;
            }
        }

        return null;
    }

    /**
     * Throw a method not allowed HTTP exception.
     */
    protected function methodNotAllowed(array $others): void
    {
        throw new \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException(
            $others, 'The '.request()->method().' method is not supported for this route.'
        );
    }

    /**
     * Get a route (if necessary) that responds when other available methods are present.
     */
    protected function checkForAlternateVerbs(Request $request): array
    {
        $methods = array_diff(['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], [$request->getMethod()]);

        $others = [];

        foreach ($methods as $method) {
            if (!is_null($this->matchAgainstRoutes($this->get($method), $request, false))) {
                $others[] = $method;
            }
        }

        return $others;
    }

    /**
     * Handle the matched route.
     */
    protected function handleMatchedRoute(Request $request, ?Route $route): Route
    {
        if (!is_null($route)) {
            return $route->bind($request);
        }

        $others = $this->checkForAlternateVerbs($request);

        if (count($others) > 0) {
            $this->methodNotAllowed($others);
        }

        throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Route not found.');
    }

    /**
     * Get routes from the collection by method.
     */
    public function get(?string $method = null): array
    {
        return is_null($method) ? $this->getRoutes() : Arr::get($this->routes, $method, []);
    }

    /**
     * Determine if the route collection contains a given named route.
     */
    public function hasNamedRoute(string $name): bool
    {
        return !is_null($this->getByName($name));
    }

    /**
     * Get a route instance by its name.
     */
    public function getByName(string $name): ?Route
    {
        return $this->nameList[$name] ?? null;
    }

    /**
     * Get a route instance by its controller action.
     */
    public function getByAction(string $action): ?Route
    {
        return $this->actionList[$action] ?? null;
    }

    /**
     * Get all of the routes in the collection.
     */
    public function getRoutes(): array
    {
        return array_values($this->allRoutes);
    }

    /**
     * Get all of the routes keyed by their HTTP verb / method.
     */
    public function getRoutesByMethod(): array
    {
        return $this->routes;
    }

    /**
     * Get all of the routes keyed by their name.
     */
    public function getRoutesByName(): array
    {
        return $this->nameList;
    }

    /**
     * Resolve the given method into a route instance.
     */
    public function resolve(string $name, array $parameters = []): string
    {
        if (!is_null($route = $this->getByName($name))) {
            return $this->substituteBindings($route, $parameters);
        }

        throw new \InvalidArgumentException("Route [{$name}] not defined.");
    }

    /**
     * Substitute the route bindings onto the route.
     */
    public function substituteBindings(Route $route, array $parameters = []): string
    {
        $uri = $route->getUri();

        foreach ($parameters as $key => $value) {
            $uri = str_replace('{'.$key.'}', $value, $uri);
            $uri = str_replace('{'.$key.'?}', $value, $uri);
        }

        return ltrim($uri, '/');
    }

    /**
     * Get an iterator for the items.
     */
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->getRoutes());
    }

    /**
     * Count the number of items in the collection.
     */
    public function count(): int
    {
        return count($this->getRoutes());
    }
}