<?php

use Viser\Application;
use Viser\Config\ConfigManager;
use Viser\Database\DatabaseManager;
use Viser\Http\Response;

if (!function_exists('app')) {
    /**
     * Get the available container instance.
     */
    function app(?string $abstract = null, array $parameters = [])
    {
        if (is_null($abstract)) {
            return Application::getInstance();
        }

        return Application::getInstance()->make($abstract, $parameters);
    }
}

if (!function_exists('config')) {
    /**
     * Get / set the specified configuration value.
     */
    function config(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return app(ConfigManager::class);
        }

        return app(ConfigManager::class)->get($key, $default);
    }
}

if (!function_exists('env')) {
    /**
     * Gets the value of an environment variable.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false) {
            return value($default);
        }

        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return null;
        }

        if (($valueLength = strlen($value)) > 1 && $value[0] === '"' && $value[$valueLength - 1] === '"') {
            return substr($value, 1, -1);
        }

        return $value;
    }
}

if (!function_exists('value')) {
    /**
     * Return the default value of the given value.
     */
    function value(mixed $value, ...$args): mixed
    {
        return $value instanceof Closure ? $value(...$args) : $value;
    }
}

if (!function_exists('response')) {
    /**
     * Create a new response instance or return the response factory.
     */
    function response(mixed $content = '', int $status = 200, array $headers = []): Response
    {
        if (func_num_args() === 0) {
            return app(Response::class);
        }

        return new Response($content, $status, $headers);
    }
}

if (!function_exists('request')) {
    /**
     * Get an instance of the current request or an input item from the request.
     */
    function request(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return app('request');
        }

        return app('request')->input($key, $default);
    }
}

if (!function_exists('route')) {
    /**
     * Generate the URL to a named route.
     */
    function route(string $name, array $parameters = [], bool $absolute = true): string
    {
        return app('router')->route($name, $parameters, $absolute);
    }
}

if (!function_exists('url')) {
    /**
     * Generate a url for the application.
     */
    function url(string $path = '', array $parameters = [], ?bool $secure = null): string
    {
        return app('url')->to($path, $parameters, $secure);
    }
}

if (!function_exists('asset')) {
    /**
     * Generate an asset path for the application.
     */
    function asset(string $path, ?bool $secure = null): string
    {
        return app('url')->asset($path, $secure);
    }
}

if (!function_exists('db')) {
    /**
     * Get a database connection instance.
     */
    function db(?string $connection = null)
    {
        return app(DatabaseManager::class)->connection($connection);
    }
}

if (!function_exists('encrypt')) {
    /**
     * Encrypt the given value.
     */
    function encrypt(mixed $value, bool $serialize = true): string
    {
        return app('encrypter')->encrypt($value, $serialize);
    }
}

if (!function_exists('decrypt')) {
    /**
     * Decrypt the given value.
     */
    function decrypt(string $payload, bool $unserialize = true): mixed
    {
        return app('encrypter')->decrypt($payload, $unserialize);
    }
}

if (!function_exists('hash_make')) {
    /**
     * Hash the given value against the bcrypt algorithm.
     */
    function hash_make(string $value, array $options = []): string
    {
        return app('hash')->make($value, $options);
    }
}

if (!function_exists('hash_check')) {
    /**
     * Check the given plain value against a hash.
     */
    function hash_check(string $value, string $hashedValue, array $options = []): bool
    {
        return app('hash')->check($value, $hashedValue, $options);
    }
}

if (!function_exists('session')) {
    /**
     * Get / set the specified session value.
     */
    function session(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return app('session');
        }

        if (is_array($key)) {
            return app('session')->put($key);
        }

        return app('session')->get($key, $default);
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Get the CSRF token value.
     */
    function csrf_token(): string
    {
        return app('session')->token();
    }
}

if (!function_exists('old')) {
    /**
     * Retrieve an old input item.
     */
    function old(?string $key = null, mixed $default = null): mixed
    {
        return app('request')->old($key, $default);
    }
}

if (!function_exists('redirect')) {
    /**
     * Get an instance of the redirector.
     */
    function redirect(?string $to = null, int $status = 302, array $headers = [], ?bool $secure = null)
    {
        if (is_null($to)) {
            return app('redirect');
        }

        return app('redirect')->to($to, $status, $headers, $secure);
    }
}

if (!function_exists('view')) {
    /**
     * Get the evaluated view contents for the given view.
     */
    function view(?string $view = null, array $data = [], array $mergeData = [])
    {
        $factory = app('view');

        if (func_num_args() === 0) {
            return $factory;
        }

        return $factory->make($view, $data, $mergeData);
    }
}

if (!function_exists('logger')) {
    /**
     * Log a debug message to the logs.
     */
    function logger(?string $message = null, array $context = [])
    {
        if (is_null($message)) {
            return app('log');
        }

        return app('log')->debug($message, $context);
    }
}

if (!function_exists('cache')) {
    /**
     * Get / set the specified cache value.
     */
    function cache(?string $key = null, mixed $default = null): mixed
    {
        if (is_null($key)) {
            return app('cache');
        }

        return app('cache')->get($key, $default);
    }
}

if (!function_exists('collect')) {
    /**
     * Create a collection from the given value.
     */
    function collect(mixed $value = null): \Illuminate\Support\Collection
    {
        return new \Illuminate\Support\Collection($value);
    }
}

if (!function_exists('array_first')) {
    /**
     * Return the first element in an array passing a given truth test.
     */
    function array_first(array $array, callable $callback = null, mixed $default = null): mixed
    {
        if (is_null($callback)) {
            if (empty($array)) {
                return $default;
            }

            foreach ($array as $item) {
                return $item;
            }
        }

        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $value;
            }
        }

        return $default;
    }
}