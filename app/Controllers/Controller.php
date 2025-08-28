<?php

namespace App\Controllers;

use BadMethodCallException;
use Viser\View\ViewManager;

abstract class Controller
{
    /**
     * The middleware registered on the controller.
     */
    protected array $middleware = [];

    /**
     * Register middleware on the controller.
     */
    public function middleware(array|string|\Closure $middleware, array $options = []): ControllerMiddlewareOptions
    {
        foreach ((array) $middleware as $m) {
            $this->middleware[] = [
                'middleware' => $m,
                'options' => &$options,
            ];
        }

        return new ControllerMiddlewareOptions($options);
    }

    /**
     * Get the middleware assigned to the controller.
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Execute an action on the controller.
     */
    public function callAction(string $method, array $parameters): \Viser\Http\Response
    {
        return $this->{$method}(...array_values($parameters));
    }

    /**
     * Handle calls to missing methods on the controller.
     */
    public function __call(string $method, array $parameters): mixed
    {
        throw new BadMethodCallException(sprintf(
            'Method %s::%s does not exist.', static::class, $method
        ));
    }

    /**
     * Render a view with data
     */
    protected function view(string $view, array $data = []): string
    {
        $viewManager = new ViewManager();
        return $viewManager->render($view, $data);
    }

    /**
     * Check if a view exists
     */
    protected function viewExists(string $view): bool
    {
        $viewManager = new ViewManager();
        return $viewManager->exists($view);
    }

    /**
     * Return a JSON response
     */
    protected function json(array $data, int $status = 200): \Viser\Http\Response
    {
        return new \Viser\Http\Response(json_encode($data), $status, ['Content-Type' => 'application/json']);
    }
}

class ControllerMiddlewareOptions
{
    /**
     * The middleware options.
     */
    protected array $options;

    /**
     * Create a new middleware option instance.
     */
    public function __construct(array &$options)
    {
        $this->options = &$options;
    }

    /**
     * Set the controller methods the middleware should apply to.
     */
    public function only(array|string $methods): static
    {
        $this->options['only'] = is_array($methods) ? $methods : func_get_args();

        return $this;
    }

    /**
     * Set the controller methods the middleware should exclude.
     */
    public function except(array|string $methods): static
    {
        $this->options['except'] = is_array($methods) ? $methods : func_get_args();

        return $this;
    }
}