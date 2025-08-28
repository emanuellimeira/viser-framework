<?php

namespace Viser\Http;

use Closure;
use Viser\Http\RouteCollection;
use Viser\Http\RouteGroup;
use Viser\Http\Validators\UriValidator;
use Viser\Http\Validators\MethodValidator;
use Viser\Http\Validators\SchemeValidator;
use Viser\Http\Validators\HostValidator;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Router
{
    /**
     * The application instance.
     */
    protected $app;

    /**
     * The route collection instance.
     */
    protected array $routes = [];

    /**
     * The currently dispatched route instance.
     */
    protected ?Route $current = null;

    /**
     * The request currently being dispatched.
     */
    protected ?Request $currentRequest = null;

    /**
     * All of the short-hand keys for middlewares.
     */
    protected array $middleware = [];

    /**
     * All of the middleware groups.
     */
    protected array $middlewareGroups = [];

    /**
     * The priority-sorted list of middleware.
     */
    protected array $middlewarePriority = [];

    /**
     * The registered route value binders.
     */
    protected array $binders = [];

    /**
     * The globally available parameter patterns.
     */
    protected array $patterns = [];

    /**
     * The route group attribute stack.
     */
    protected array $groupStack = [];

    /**
     * Create a new Router instance.
     */
    public function __construct($app = null)
    {
        $this->app = $app;
    }

    /**
     * Register a new GET route with the router.
     */
    public function get(string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute(['GET', 'HEAD'], $uri, $action);
    }

    /**
     * Register a new POST route with the router.
     */
    public function post(string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute('POST', $uri, $action);
    }

    /**
     * Register a new PUT route with the router.
     */
    public function put(string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute('PUT', $uri, $action);
    }

    /**
     * Register a new PATCH route with the router.
     */
    public function patch(string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute('PATCH', $uri, $action);
    }

    /**
     * Register a new DELETE route with the router.
     */
    public function delete(string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute('DELETE', $uri, $action);
    }

    /**
     * Register a new OPTIONS route with the router.
     */
    public function options(string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute('OPTIONS', $uri, $action);
    }

    /**
     * Register a new route responding to all verbs.
     */
    public function any(string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute(['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], $uri, $action);
    }

    /**
     * Register a new route with the given verbs.
     */
    public function match(array|string $methods, string $uri, array|string|callable|null $action = null): Route
    {
        return $this->addRoute(array_map('strtoupper', (array) $methods), $uri, $action);
    }

    /**
     * Register an array of resource controllers.
     */
    public function resources(array $resources, array $options = []): void
    {
        foreach ($resources as $name => $controller) {
            $this->resource($name, $controller, $options);
        }
    }

    /**
     * Route a resource to a controller.
     */
    public function resource(string $name, string $controller, array $options = []): void
    {
        $only = $options['only'] ?? ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'];
        $except = $options['except'] ?? [];

        $only = array_diff($only, $except);

        foreach ($only as $method) {
            $this->addResourceRoute($name, $method, $controller, $options);
        }
    }

    /**
     * Add a resource route to the router.
     */
    protected function addResourceRoute(string $name, string $method, string $controller, array $options): void
    {
        $uri = $this->getResourceUri($name, $method);
        $action = $this->getResourceAction($name, $controller, $method, $options);

        $this->addRoute($this->getResourceMethods($method), $uri, $action);
    }

    /**
     * Get the URI for a resource method.
     */
    protected function getResourceUri(string $name, string $method): string
    {
        $uri = $name;

        if (in_array($method, ['show', 'edit', 'update', 'destroy'])) {
            $uri .= '/{'.$this->getResourceWildcard($name).'}';
        }

        if ($method === 'create') {
            $uri .= '/create';
        } elseif ($method === 'edit') {
            $uri .= '/edit';
        }

        return $uri;
    }

    /**
     * Get the action for a resource method.
     */
    protected function getResourceAction(string $name, string $controller, string $method, array $options): array
    {
        $action = ['uses' => $controller.'@'.$method, 'as' => $name.'.'.$method];

        if (isset($options['middleware'])) {
            $action['middleware'] = $options['middleware'];
        }

        return $action;
    }

    /**
     * Get the HTTP methods for a resource method.
     */
    protected function getResourceMethods(string $method): array|string
    {
        return match ($method) {
            'index', 'create', 'show', 'edit' => 'GET',
            'store' => 'POST',
            'update' => ['PUT', 'PATCH'],
            'destroy' => 'DELETE',
            default => ['GET', 'POST'],
        };
    }

    /**
     * Get the resource wildcard for the given name.
     */
    protected function getResourceWildcard(string $name): string
    {
        return str_replace('/', '.', $name);
    }

    /**
     * Create a route group with shared attributes.
     */
    public function group(array $attributes, Closure|string $routes): void
    {
        $this->updateGroupStack($attributes);

        $this->loadRoutes($routes);

        array_pop($this->groupStack);
    }

    /**
     * Update the group stack with the given attributes.
     */
    protected function updateGroupStack(array $attributes): void
    {
        if (!empty($this->groupStack)) {
            $attributes = $this->mergeWithLastGroup($attributes);
        }

        $this->groupStack[] = $attributes;
    }

    /**
     * Merge the given array with the last group stack.
     */
    protected function mergeWithLastGroup(array $new): array
    {
        return RouteGroup::merge($new, end($this->groupStack));
    }

    /**
     * Load the provided routes.
     */
    protected function loadRoutes(Closure|string $routes): void
    {
        if ($routes instanceof Closure) {
            $routes($this);
        } else {
            (new RouteFileRegistrar($this))->register($routes);
        }
    }

    /**
     * Add a route to the underlying route collection.
     */
    public function addRoute(array|string $methods, string $uri, mixed $action): Route
    {
        return $this->routes[] = $this->createRoute($methods, $uri, $action);
    }

    /**
     * Create a new route instance.
     */
    protected function createRoute(array|string $methods, string $uri, mixed $action): Route
    {
        if ($this->actionReferencesController($action)) {
            $action = $this->convertToControllerAction($action);
        }

        $route = $this->newRoute(
            $methods, $this->prefix($uri), $action
        );

        if ($this->hasGroupStack()) {
            $this->mergeGroupAttributesIntoRoute($route);
        }

        $this->addWhereClausesToRoute($route);

        return $route;
    }

    /**
     * Create a new Route object.
     */
    protected function newRoute(array|string $methods, string $uri, mixed $action): Route
    {
        return (new Route($methods, $uri, $action))
                    ->setRouter($this)
                    ->setContainer($this->app);
    }

    /**
     * Prefix the given URI with the last prefix.
     */
    public function prefix(string $uri): string
    {
        return trim(trim($this->getLastGroupPrefix(), '/').'/'.$uri, '/') ?: '/';
    }

    /**
     * Get the prefix from the last group on the stack.
     */
    public function getLastGroupPrefix(): string
    {
        if (!empty($this->groupStack)) {
            $last = end($this->groupStack);

            return $last['prefix'] ?? '';
        }

        return '';
    }

    /**
     * Determine if the action is routing to a controller.
     */
    protected function actionReferencesController(mixed $action): bool
    {
        if (!$action || is_callable($action)) {
            return false;
        }

        return is_string($action) || (isset($action['uses']) && is_string($action['uses']));
    }

    /**
     * Add a controller based route action to the action array.
     */
    protected function convertToControllerAction(array|string $action): array
    {
        if (is_string($action)) {
            $action = ['uses' => $action];
        }

        if (!empty($this->groupStack)) {
            $action['uses'] = $this->prependGroupNamespace($action['uses']);
        }

        $action['controller'] = $action['uses'];

        return $action;
    }

    /**
     * Prepend the last group namespace onto the use clause.
     */
    protected function prependGroupNamespace(string $class): string
    {
        $group = end($this->groupStack);

        return isset($group['namespace']) && !str_starts_with($class, '\\')
                ? $group['namespace'].'\\'.$class : $class;
    }

    /**
     * Determine if the router currently has a group stack.
     */
    public function hasGroupStack(): bool
    {
        return !empty($this->groupStack);
    }

    /**
     * Merge the group stack with the controller action.
     */
    protected function mergeGroupAttributesIntoRoute(Route $route): void
    {
        $route->setAction($this->mergeWithLastGroup($route->getAction()));
    }

    /**
     * Add the necessary where clauses to the route based on its initial registration.
     */
    protected function addWhereClausesToRoute(Route $route): void
    {
        $route->where(array_intersect_key(
            $this->patterns, array_flip((array) $route->parameterNames())
        ));
    }

    /**
     * Dispatch the request to the application.
     */
    public function dispatch(Request $request): Response
    {
        $this->currentRequest = $request;

        return $this->dispatchToRoute($request);
    }

    /**
     * Dispatch the request to a route and return the response.
     */
    public function dispatchToRoute(Request $request): Response
    {
        return $this->runRoute($request, $this->findRoute($request));
    }

    /**
     * Find the route matching a given request.
     */
    protected function findRoute(Request $request): Route
    {
        $this->current = $route = $this->routes[$this->findRouteIndex($request)];

        return $route->bind($request);
    }

    /**
     * Find the route index matching a given request.
     */
    protected function findRouteIndex(Request $request): int
    {
        foreach ($this->routes as $index => $route) {
            if ($route->matches($request)) {
                return $index;
            }
        }

        throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    /**
     * Return the response for the given route.
     */
    protected function runRoute(Request $request, Route $route): Response
    {
        $request->setRouteResolver(function () use ($route) {
            return $route;
        });

        return $route->run();
    }

    /**
     * Get the currently dispatched route instance.
     */
    public function getCurrentRoute(): ?Route
    {
        return $this->current;
    }

    /**
     * Get the current request being dispatched.
     */
    public function getCurrentRequest(): ?Request
    {
        return $this->currentRequest;
    }

    /**
     * Get all of the defined middleware short-hand names.
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Register a short-hand name for a middleware.
     */
    public function aliasMiddleware(string $name, string $class): static
    {
        $this->middleware[$name] = $class;

        return $this;
    }

    /**
     * Check if a middlewareGroup with the given name exists.
     */
    public function hasMiddlewareGroup(string $name): bool
    {
        return array_key_exists($name, $this->middlewareGroups);
    }

    /**
     * Get all of the defined middleware groups.
     */
    public function getMiddlewareGroups(): array
    {
        return $this->middlewareGroups;
    }

    /**
     * Register a group of middleware.
     */
    public function middlewareGroup(string $name, array $middleware): static
    {
        $this->middlewareGroups[$name] = $middleware;

        return $this;
    }

    /**
     * Add a middleware to the beginning of a middleware group.
     */
    public function prependMiddlewareToGroup(string $group, string $middleware): static
    {
        if (isset($this->middlewareGroups[$group])) {
            array_unshift($this->middlewareGroups[$group], $middleware);
        }

        return $this;
    }

    /**
     * Add a middleware to the end of a middleware group.
     */
    public function pushMiddlewareToGroup(string $group, string $middleware): static
    {
        if (!isset($this->middlewareGroups[$group])) {
            $this->middlewareGroups[$group] = [];
        }

        $this->middlewareGroups[$group][] = $middleware;

        return $this;
    }

    /**
     * Register a model binder for a wildcard.
     */
    public function model(string $key, string $class, ?Closure $callback = null): void
    {
        $this->bind($key, function ($value) use ($class, $callback) {
            if (is_null($value)) {
                return;
            }

            if ($model = (new $class)->where('id', $value)->first()) {
                return $model;
            }

            if ($callback instanceof Closure) {
                return $callback($value);
            }

            throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
        });
    }

    /**
     * Add a new route parameter binder.
     */
    public function bind(string $key, callable|string $binder): void
    {
        $this->binders[str_replace('-', '_', $key)] = $binder;
    }

    /**
     * Register a new substituted route parameter binder.
     */
    public function substituteBindings(Route $route): Route
    {
        foreach ($route->parameters() as $key => $value) {
            if (isset($this->binders[$key])) {
                $route->setParameter($key, $this->performBinding($key, $value, $route));
            }
        }

        return $route;
    }

    /**
     * Perform parameter binding for the given value.
     */
    protected function performBinding(string $key, string $value, Route $route): mixed
    {
        return call_user_func($this->binders[$key], $value, $route);
    }

    /**
     * Set a global where pattern on all routes.
     */
    public function pattern(string $key, string $pattern): void
    {
        $this->patterns[$key] = $pattern;
    }

    /**
     * Set a group of global where patterns on all routes.
     */
    public function patterns(array $patterns): void
    {
        foreach ($patterns as $key => $pattern) {
            $this->pattern($key, $pattern);
        }
    }

    /**
     * Get the global "where" patterns.
     */
    public function getPatterns(): array
    {
        return $this->patterns;
    }
}