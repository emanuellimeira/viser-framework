<?php

namespace Viser\Http;

use Illuminate\Container\Container;

class ControllerDispatcher
{
    /**
     * The container instance.
     */
    protected Container $container;

    /**
     * Create a new controller dispatcher instance.
     */
    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Dispatch a request to a given controller and method.
     */
    public function dispatch(Route $route, object $controller, string $method): Response
    {
        $parameters = $this->resolveClassMethodDependencies(
            $route->parametersWithoutNulls(), $controller, $method
        );

        if (method_exists($controller, 'callAction')) {
            return $controller->callAction($method, $parameters);
        }

        return $controller->{$method}(...array_values($parameters));
    }

    /**
     * Resolve the given method's type-hinted dependencies.
     */
    public function resolveClassMethodDependencies(array $parameters, object $instance, string $method): array
    {
        if (!method_exists($instance, $method)) {
            return $parameters;
        }

        return $this->resolveMethodDependencies(
            $parameters, new \ReflectionMethod($instance, $method)
        );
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
        return !is_null(array_first($parameters, fn ($value) => is_object($value) && is_a($value, $class)));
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
}