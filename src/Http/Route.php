<?php

namespace Viser\Http;

use Closure;
use Viser\Http\Validators\UriValidator;
use Viser\Http\Validators\MethodValidator;
use Viser\Http\Validators\SchemeValidator;
use Viser\Http\Validators\HostValidator;
use Symfony\Component\Routing\CompiledRoute;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Route
{
    /**
     * The URI pattern the route responds to.
     */
    public string $uri;

    /**
     * The HTTP methods the route responds to.
     */
    public array $methods;

    /**
     * The route action array.
     */
    public array $action;

    /**
     * The router instance used by the route.
     */
    protected ?Router $router = null;

    /**
     * The container instance used by the route.
     */
    protected $container;

    /**
     * The regular expression requirements.
     */
    public array $wheres = [];

    /**
     * The array of matched parameters.
     */
    public array $parameters = [];

    /**
     * The original parameters before any modifications.
     */
    public array $originalParameters = [];

    /**
     * The parameter names for the route.
     */
    public ?array $parameterNames = null;

    /**
     * The compiled version of the route.
     */
    public $compiled = null;

    /**
     * The controller instance.
     */
    protected $controller;

    /**
     * The route validators.
     */
    protected static array $validators;

    /**
     * The default values for the route.
     */
    public array $defaults = [];

    /**
     * Create a new Route instance.
     */
    public function __construct(array|string $methods, string $uri, mixed $action)
    {
        $this->uri = $uri;
        $this->methods = (array) $methods;
        $this->action = $this->parseAction($action);

        if (in_array('GET', $this->methods) && !in_array('HEAD', $this->methods)) {
            $this->methods[] = 'HEAD';
        }
    }

    /**
     * Parse the route action into a standard array.
     */
    protected function parseAction(mixed $action): array
    {
        return RouteAction::parse($this->uri, $action);
    }

    /**
     * Run the route action and return the response.
     */
    public function run(): Response
    {
        $this->container = $this->container ?: app();

        try {
            if ($this->isControllerAction()) {
                return $this->runController();
            }

            return $this->runCallable();
        } catch (\Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Checks whether the route's action is a controller.
     */
    protected function isControllerAction(): bool
    {
        return is_string($this->action['uses']) && !$this->isSerializedClosure();
    }

    /**
     * Checks whether the route's action is a serialized Closure.
     */
    protected function isSerializedClosure(): bool
    {
        return RouteAction::containsSerializedClosure($this->action);
    }

    /**
     * Run the route action and return the response.
     */
    protected function runCallable(): Response
    {
        $callable = $this->action['uses'];

        if ($this->isSerializedClosure()) {
            $callable = unserialize($this->action['uses'])->getClosure();
        }

        return $this->prepareResponse(
            $this->container->call($callable, $this->resolveMethodDependencies(
                $this->parametersWithoutNulls(), new \ReflectionFunction($callable)
            ))
        );
    }

    /**
     * Run the route action and return the response.
     */
    protected function runController(): Response
    {
        return $this->controllerDispatcher()->dispatch(
            $this, $this->getController(), $this->getControllerMethod()
        );
    }

    /**
     * Get the controller instance for the route.
     */
    public function getController(): object
    {
        if (!$this->controller) {
            $class = $this->parseControllerCallback()[0];

            $this->controller = $this->container->make(ltrim($class, '\\'));
        }

        return $this->controller;
    }

    /**
     * Get the controller method used for the route.
     */
    protected function getControllerMethod(): string
    {
        return $this->parseControllerCallback()[1];
    }

    /**
     * Parse the controller.
     */
    protected function parseControllerCallback(): array
    {
        return Str::parseCallback($this->action['uses']);
    }

    /**
     * Get the controller dispatcher instance.
     */
    public function controllerDispatcher()
    {
        if ($this->container->bound(ControllerDispatcher::class)) {
            return $this->container->make(ControllerDispatcher::class);
        }

        return new ControllerDispatcher($this->container);
    }

    /**
     * Resolve the given method's type-hinted dependencies.
     */
    public function resolveMethodDependencies(array $parameters, \ReflectionFunctionAbstract $reflector): array
    {
        $instanceCount = 0;

        $values = array_values($parameters);

        $skippedValue = false;

        foreach ($reflector->getParameters() as $key => $parameter) {
            $instance = $this->transformDependency($parameter, $parameters, $skippedValue);

            if (!is_null($instance)) {
                $instanceCount++;

                $this->spliceIntoParameters($parameters, $key, $instance);
            } elseif (!isset($values[$key - $instanceCount]) &&
                      $parameter->isDefaultValueAvailable()) {
                $this->spliceIntoParameters($parameters, $key, $parameter->getDefaultValue());
            }
        }

        return $parameters;
    }

    /**
     * Attempt to transform the given parameter into a class instance.
     */
    protected function transformDependency(\ReflectionParameter $parameter, array $parameters, bool &$skippedValue): mixed
    {
        $className = $this->getParameterClassName($parameter);

        if ($className && !$this->alreadyInParameters($className, $parameters)) {
            $skippedValue = false;

            return $parameter->isDefaultValueAvailable()
                ? $parameter->getDefaultValue()
                : $this->container->make($className);
        } elseif ($className) {
            $skippedValue = true;

            return null;
        }

        return null;
    }

    /**
     * Get the class name of the given parameter's type, if possible.
     */
    protected function getParameterClassName(\ReflectionParameter $parameter): ?string
    {
        $type = $parameter->getType();

        if (!$type instanceof \ReflectionNamedType || $type->isBuiltin()) {
            return null;
        }

        $name = $type->getName();

        if (!is_null($class = \ReflectionClass::class) && (new $class($name))->isInstantiable()) {
            return $name;
        }

        return null;
    }

    /**
     * Determine if an object of the given class is in the list of parameters.
     */
    protected function alreadyInParameters(string $class, array $parameters): bool
    {
        return !is_null(Arr::first($parameters, fn ($value) => is_object($value) && is_a($value, $class)));
    }

    /**
     * Splice the given value into the parameter list.
     */
    protected function spliceIntoParameters(array &$parameters, int $offset, mixed $value): void
    {
        array_splice(
            $parameters, $offset, 0, [$value]
        );
    }

    /**
     * Handle the given exception.
     */
    protected function handleException(\Throwable $e): Response
    {
        if (env('APP_DEBUG', false)) {
            $content = '<h1>500 Internal Server Error</h1>';
            $content .= '<p><strong>Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
            $content .= '<p><strong>File:</strong> ' . htmlspecialchars($e->getFile()) . '</p>';
            $content .= '<p><strong>Line:</strong> ' . $e->getLine() . '</p>';
            $content .= '<details><summary>Stack trace</summary><pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre></details>';
            return new Response($content, 500);
        }
        
        return new Response('Internal Server Error', 500);
    }

    /**
     * Create a response instance from the given value.
     */
    public function prepareResponse(mixed $response): Response
    {
        return static::toResponse($response);
    }

    /**
     * Static version of prepareResponse.
     */
    public static function toResponse(mixed $response): Response
    {
        if ($response instanceof Response) {
            return $response;
        }

        if ($response instanceof \Symfony\Component\HttpFoundation\Response) {
            $response = new Response($response->getContent(), $response->getStatusCode(), $response->headers->all());
        } elseif (!$response instanceof Response) {
            $response = new Response($response);
        }

        return $response;
    }

    /**
     * Determine if the route matches given request.
     */
    public function matches(Request $request, bool $includingMethod = true): bool
    {
        $this->compileRoute();

        foreach ($this->getValidators() as $validator) {
            if (!$includingMethod && $validator instanceof MethodValidator) {
                continue;
            }

            if (!$validator->matches($this, $request)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Compile the route into a Symfony CompiledRoute instance.
     */
    protected function compileRoute()
    {
        if (!$this->compiled) {
            $this->compiled = $this->toSymfonyRoute()->compile();
        }

        return $this->compiled;
    }

    /**
     * Convert the route to a Symfony route.
     */
    public function toSymfonyRoute(): \Symfony\Component\Routing\Route
    {
        return new \Symfony\Component\Routing\Route(
            preg_replace('/\{(\w+?)\?\}/', '{$1}', $this->uri), $this->action,
            $this->wheres, [], $this->getDomain() ?: '', [], $this->methods
        );
    }

    /**
     * Get the route validators for the instance.
     */
    public static function getValidators(): array
    {
        if (isset(static::$validators)) {
            return static::$validators;
        }

        return static::$validators = [
            new UriValidator, new MethodValidator,
            new SchemeValidator, new HostValidator,
        ];
    }

    /**
     * Bind the route to a given request for execution.
     */
    public function bind(Request $request): static
    {
        $this->compileRoute();

        $this->parameters = (new RouteParameterBinder($this))
                                ->parameters($request);

        $this->originalParameters = $this->parameters;

        return $this;
    }

    /**
     * Determine if the route has parameters.
     */
    public function hasParameters(): bool
    {
        return isset($this->parameters);
    }

    /**
     * Get the key / value list of parameters for the route.
     */
    public function parameters(): array
    {
        if (isset($this->parameters)) {
            return $this->parameters;
        }

        throw new \LogicException('Route is not bound.');
    }

    /**
     * Get the key / value list of parameters without null values.
     */
    public function parametersWithoutNulls(): array
    {
        return array_filter($this->parameters(), fn ($p) => !is_null($p));
    }

    /**
     * Get all of the parameter names for the route.
     */
    public function parameterNames(): array
    {
        if (isset($this->parameterNames)) {
            return $this->parameterNames;
        }

        return $this->parameterNames = $this->compileParameterNames();
    }

    /**
     * Get the parameter names for the route.
     */
    protected function compileParameterNames(): array
    {
        preg_match_all('/\{(.*?)\}/', $this->getDomain().$this->uri, $matches);

        return array_map(fn ($m) => trim($m, '?'), $matches[1]);
    }

    /**
     * Get a given parameter from the route.
     */
    public function parameter(string $name, mixed $default = null): mixed
    {
        return Arr::get($this->parameters(), $name, $default);
    }

    /**
     * Set a parameter to the given value.
     */
    public function setParameter(string $name, mixed $value): void
    {
        $this->parameters();

        $this->parameters[$name] = $value;
    }

    /**
     * Unset a parameter on the route if it is set.
     */
    public function forgetParameter(string $name): void
    {
        $this->parameters();

        unset($this->parameters[$name]);
    }

    /**
     * Get the domain defined for the route.
     */
    public function getDomain(): ?string
    {
        return isset($this->action['domain'])
                ? str_replace(['http://', 'https://'], '', $this->action['domain']) : null;
    }

    /**
     * Get the URI associated with the route.
     */
    public function getUri(): string
    {
        return $this->uri;
    }

    /**
     * Set the URI that the route responds to.
     */
    public function setUri(string $uri): static
    {
        $this->uri = $uri;

        return $this;
    }

    /**
     * Get the prefix of the route instance.
     */
    public function getPrefix(): ?string
    {
        return $this->action['prefix'] ?? null;
    }

    /**
     * Add a prefix to the route URI.
     */
    public function prefix(string $prefix): static
    {
        $this->uri = trim($prefix, '/').'/'.trim($this->uri, '/');

        return $this;
    }

    /**
     * Get the HTTP verbs the route responds to.
     */
    public function methods(): array
    {
        return $this->methods;
    }

    /**
     * Determine if the route only responds to HTTP requests.
     */
    public function httpOnly(): bool
    {
        return in_array('http', $this->action, true);
    }

    /**
     * Determine if the route only responds to HTTPS requests.
     */
    public function httpsOnly(): bool
    {
        return $this->secure();
    }

    /**
     * Determine if the route only responds to HTTPS requests.
     */
    public function secure(): bool
    {
        return in_array('https', $this->action, true);
    }

    /**
     * Get the action name for the route.
     */
    public function getActionName(): string
    {
        return $this->action['controller'] ?? 'Closure';
    }

    /**
     * Get the action array or one of its properties for the route.
     */
    public function getAction(?string $key = null): mixed
    {
        return Arr::get($this->action, $key);
    }

    /**
     * Set the action array for the route.
     */
    public function setAction(array $action): static
    {
        $this->action = $action;

        if (isset($this->action['domain'])) {
            $this->domain = $this->action['domain'];
        }

        return $this;
    }

    /**
     * Get the name of the route instance.
     */
    public function getName(): ?string
    {
        return $this->action['as'] ?? null;
    }

    /**
     * Add or change the route name.
     */
    public function name(string $name): static
    {
        $this->action['as'] = isset($this->action['as']) ? $this->action['as'].$name : $name;

        return $this;
    }

    /**
     * Determine whether the route's name matches the given patterns.
     */
    public function named(...$patterns): bool
    {
        if (is_null($routeName = $this->getName())) {
            return false;
        }

        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Set the handler for the route.
     */
    public function uses(callable|string $action): static
    {
        $this->action['uses'] = $action;

        if (is_string($action)) {
            $this->action['controller'] = $action;
        }

        return $this;
    }

    /**
     * Set the router instance on the route.
     */
    public function setRouter(Router $router): static
    {
        $this->router = $router;

        return $this;
    }

    /**
     * Set the container instance on the route.
     */
    public function setContainer($container): static
    {
        $this->container = $container;

        return $this;
    }

    /**
     * Set a regular expression requirement on the route.
     */
    public function where(array|string $name, ?string $expression = null): static
    {
        foreach ($this->parseWhere($name, $expression) as $name => $expression) {
            $this->wheres[$name] = $expression;
        }

        return $this;
    }

    /**
     * Parse arguments to the where method into an array.
     */
    protected function parseWhere(array|string $name, ?string $expression): array
    {
        return is_array($name) ? $name : [$name => $expression];
    }

    /**
     * Set a list of regular expression requirements on the route.
     */
    public function whereIn(string $name, array $values): static
    {
        return $this->where($name, implode('|', $values));
    }

    /**
     * Set a regular expression requirement on the route.
     */
    public function whereNumber(array|string $name): static
    {
        return $this->assignExpressionToParameters($name, '[0-9]+');
    }

    /**
     * Set a regular expression requirement on the route.
     */
    public function whereAlpha(array|string $name): static
    {
        return $this->assignExpressionToParameters($name, '[a-zA-Z]+');
    }

    /**
     * Set a regular expression requirement on the route.
     */
    public function whereAlphaNumeric(array|string $name): static
    {
        return $this->assignExpressionToParameters($name, '[a-zA-Z0-9]+');
    }

    /**
     * Set a regular expression requirement on the route.
     */
    public function whereUuid(array|string $name): static
    {
        return $this->assignExpressionToParameters($name, '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}');
    }

    /**
     * Assign the given expression to the given parameters.
     */
    protected function assignExpressionToParameters(array|string $name, string $expression): static
    {
        $names = is_array($name) ? $name : [$name];
        $wheres = [];
        foreach ($names as $n) {
            $wheres[$n] = $expression;
        }
        return $this->where($wheres);
    }

    /**
     * Add a middleware to the route.
     */
    public function middleware(array|string|null $middleware): static
    {
        if (is_null($middleware)) {
            return $this;
        }

        $middleware = Arr::wrap($middleware);

        foreach ($middleware as $index => $value) {
            $middleware[$index] = (string) $value;
        }

        $this->action['middleware'] = array_merge(
            (array) ($this->action['middleware'] ?? []), $middleware
        );

        return $this;
    }

    /**
     * Get the middleware attached to the route.
     */
    public function gatherMiddleware(): array
    {
        if (!is_null($this->router)) {
            return $this->router->gatherRouteMiddleware($this);
        }

        return [];
    }

    /**
     * Get or set the middlewares attached to the route.
     */
    public function getMiddleware(): array
    {
        return (array) ($this->action['middleware'] ?? []);
    }

    /**
     * Get the route middleware excluding any middleware that should be skipped.
     */
    public function excludedMiddleware(): array
    {
        return (array) ($this->action['excluded_middleware'] ?? []);
    }

    /**
     * Specify middleware that should be skipped during routing.
     */
    public function withoutMiddleware(array|string $middleware): static
    {
        $this->action['excluded_middleware'] = array_merge(
            (array) ($this->action['excluded_middleware'] ?? []),
            Arr::wrap($middleware)
        );

        return $this;
    }

    /**
     * Get the compiled version of the route.
     */
    public function getCompiled()
    {
        return $this->compiled;
    }

    /**
     * Set the compiled version of the route.
     */
    public function setCompiled($compiled): static
    {
        $this->compiled = $compiled;

        return $this;
    }

    /**
     * Dynamically access route parameters.
     */
    public function __get(string $key): mixed
    {
        return $this->parameter($key);
    }
}