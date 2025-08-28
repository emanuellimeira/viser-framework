<?php

namespace Viser\Http;

use Closure;
use Illuminate\Support\Str;
use UnexpectedValueException;

class RouteAction
{
    /**
     * Parse the given action into an array.
     */
    public static function parse(string $uri, mixed $action): array
    {
        if (is_null($action)) {
            return static::missingAction($uri);
        }

        if (is_callable($action, true)) {
            return !is_array($action) ? ['uses' => $action] : [
                'uses' => $action[0].'@'.$action[1],
                'controller' => $action[0].'@'.$action[1],
            ];
        } elseif (!isset($action['uses'])) {
            $action['uses'] = static::findCallable($action);
        }

        if (is_string($action['uses']) && !Str::contains($action['uses'], '@')) {
            $action['uses'] = static::makeInvokable($action['uses']);
        }

        return $action;
    }

    /**
     * Get an action for a route that has no action.
     */
    protected static function missingAction(string $uri): array
    {
        return ['uses' => function () use ($uri) {
            throw new \LogicException("Route for [{$uri}] has no action.");
        }];
    }

    /**
     * Find the callable in an action array.
     */
    protected static function findCallable(array $action): callable
    {
        return array_values($action)[0];
    }

    /**
     * Make an action for an invokable controller.
     */
    protected static function makeInvokable(string $action): string
    {
        if (!method_exists($action, '__invoke')) {
            throw new UnexpectedValueException("Invalid route action: [{$action}].");
        }

        return $action.'@__invoke';
    }

    /**
     * Determine if the given array actions contain a serialized Closure.
     */
    public static function containsSerializedClosure(array $action): bool
    {
        return is_string($action['uses']) && Str::startsWith($action['uses'], [
            'C:32:"Opis\\Closure\\SerializableClosure"',
            'C:47:"Laravel\\SerializableClosure\\SerializableClosure"',
            'O:47:"Laravel\\SerializableClosure\\SerializableClosure"',
        ]);
    }
}