<?php

namespace Viser\Http;

use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class Request extends SymfonyRequest
{
    /**
     * The decoded JSON content for the request.
     */
    protected ?array $json = null;

    /**
     * All of the converted files for the request.
     */
    protected array $convertedFiles;

    /**
     * The user resolver callback.
     */
    protected ?\Closure $userResolver = null;

    /**
     * The route resolver callback.
     */
    protected ?\Closure $routeResolver = null;

    /**
     * Create a new Illuminate HTTP request from server variables.
     */
    public static function capture(): static
    {
        static::enableHttpMethodParameterOverride();

        return static::createFromGlobals();
    }

    /**
     * Return the Request instance.
     */
    public function instance(): static
    {
        return $this;
    }

    /**
     * Get the request method.
     */
    public function method(): string
    {
        return $this->getMethod();
    }

    /**
     * Get the root URL for the application.
     */
    public function root(): string
    {
        return rtrim($this->getSchemeAndHttpHost().$this->getBaseUrl(), '/');
    }

    /**
     * Get the URL (no query string) for the request.
     */
    public function url(): string
    {
        return rtrim(preg_replace('/\?.*/', '', $this->getUri()), '/');
    }

    /**
     * Get the full URL for the request.
     */
    public function fullUrl(): string
    {
        $query = $this->getQueryString();

        $question = $this->getBaseUrl().$this->getPathInfo() === '/' ? '/?' : '?';

        return $query ? $this->url().$question.$query : $this->url();
    }

    /**
     * Get the full URL for the request with the added query string parameters.
     */
    public function fullUrlWithQuery(array $query): string
    {
        $question = $this->getBaseUrl().$this->getPathInfo() === '/' ? '/?' : '?';

        return count($this->query()) > 0
            ? $this->url().$question.Arr::query(array_merge($this->query(), $query))
            : $this->fullUrl().$question.Arr::query($query);
    }

    /**
     * Get the current path info for the request.
     */
    public function path(): string
    {
        $pattern = trim($this->getPathInfo(), '/');

        return $pattern == '' ? '/' : $pattern;
    }

    /**
     * Get the current decoded path info for the request.
     */
    public function decodedPath(): string
    {
        return rawurldecode($this->path());
    }

    /**
     * Get a segment from the URI (1 based index).
     */
    public function segment(int $index, ?string $default = null): ?string
    {
        return Arr::get($this->segments(), $index - 1, $default);
    }

    /**
     * Get all of the segments for the request path.
     */
    public function segments(): array
    {
        $segments = explode('/', $this->decodedPath());

        return array_values(array_filter($segments, fn ($value) => $value !== ''));
    }

    /**
     * Determine if the current request URI matches a pattern.
     */
    public function is(...$patterns): bool
    {
        $path = $this->decodedPath();

        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $path)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine if the route name matches a given pattern.
     */
    public function routeIs(...$patterns): bool
    {
        return $this->route() && $this->route()->named(...$patterns);
    }

    /**
     * Determine if the current request URL and query string matches a pattern.
     */
    public function fullUrlIs(...$patterns): bool
    {
        $url = $this->fullUrl();

        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $url)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the host name.
     */
    public function host(): string
    {
        return $this->getHost();
    }

    /**
     * Get the HTTP host being requested.
     */
    public function httpHost(): string
    {
        return $this->getHttpHost();
    }

    /**
     * Get the scheme and HTTP host.
     */
    public function schemeAndHttpHost(): string
    {
        return $this->getSchemeAndHttpHost();
    }

    /**
     * Determine if the request is the result of an AJAX call.
     */
    public function ajax(): bool
    {
        return $this->isXmlHttpRequest();
    }

    /**
     * Determine if the request is the result of a PJAX call.
     */
    public function pjax(): bool
    {
        return $this->headers->get('X-PJAX') == true;
    }

    /**
     * Determine if the request is the result of a prefetch call.
     */
    public function prefetch(): bool
    {
        return strcasecmp($this->server->get('HTTP_X_MOZ'), 'prefetch') === 0 ||
               strcasecmp($this->headers->get('Purpose'), 'prefetch') === 0 ||
               strcasecmp($this->headers->get('Sec-Purpose'), 'prefetch') === 0;
    }

    /**
     * Determine if the request is over HTTPS.
     */
    public function secure(): bool
    {
        return $this->isSecure();
    }

    /**
     * Get the client IP address.
     */
    public function ip(): ?string
    {
        return $this->getClientIp();
    }

    /**
     * Get the client IP addresses.
     */
    public function ips(): array
    {
        return $this->getClientIps();
    }

    /**
     * Get the client user agent.
     */
    public function userAgent(): ?string
    {
        return $this->headers->get('User-Agent');
    }

    /**
     * Retrieve an input item from the request.
     */
    public function input(?string $key = null, mixed $default = null): mixed
    {
        return data_get(
            $this->getInputSource()->all() + $this->query->all(), $key, $default
        );
    }

    /**
     * Get a subset containing the provided keys with values from the input data.
     */
    public function only(array|string $keys): array
    {
        $results = [];

        $input = $this->all();

        $placeholder = new \stdClass;

        foreach (is_array($keys) ? $keys : func_get_args() as $key) {
            $value = data_get($input, $key, $placeholder);

            if ($value !== $placeholder) {
                Arr::set($results, $key, $value);
            }
        }

        return $results;
    }

    /**
     * Get all of the input except for a specified array of items.
     */
    public function except(array|string $keys): array
    {
        $keys = is_array($keys) ? $keys : func_get_args();

        $results = $this->all();

        Arr::forget($results, $keys);

        return $results;
    }

    /**
     * Retrieve a query string item from the request.
     */
    public function query(?string $key = null, mixed $default = null): mixed
    {
        return $this->retrieveItem('query', $key, $default);
    }

    /**
     * Retrieve a request payload item from the request.
     */
    public function post(?string $key = null, mixed $default = null): mixed
    {
        return $this->retrieveItem('request', $key, $default);
    }

    /**
     * Determine if a cookie is set on the request.
     */
    public function hasCookie(string $key): bool
    {
        return !is_null($this->cookie($key));
    }

    /**
     * Retrieve a cookie from the request.
     */
    public function cookie(?string $key = null, mixed $default = null): mixed
    {
        return $this->retrieveItem('cookies', $key, $default);
    }

    /**
     * Get all of the input and files for the request.
     */
    public function all(?array $keys = null): array
    {
        $input = array_replace_recursive($this->input(), $this->allFiles());

        if (!$keys) {
            return $input;
        }

        $results = [];

        foreach (is_array($keys) ? $keys : func_get_args() as $key) {
            Arr::set($results, $key, Arr::get($input, $key));
        }

        return $results;
    }

    /**
     * Retrieve a parameter item from a given source.
     */
    protected function retrieveItem(string $source, ?string $key, mixed $default): mixed
    {
        if (is_null($key)) {
            return $this->$source->all();
        }

        return $this->$source->get($key, $default);
    }

    /**
     * Get the input source for the request.
     */
    protected function getInputSource()
    {
        if ($this->isJson()) {
            return $this->json();
        }

        return in_array($this->getRealMethod(), ['GET', 'HEAD']) ? $this->query : $this->request;
    }

    /**
     * Determine if the request is sending JSON.
     */
    public function isJson(): bool
    {
        return Str::contains($this->header('CONTENT_TYPE') ?? '', ['/json', '+json']);
    }

    /**
     * Get the JSON payload for the request.
     */
    public function json(?string $key = null, mixed $default = null): mixed
    {
        if (!isset($this->json)) {
            $this->json = json_decode($this->getContent(), true);
        }

        if (is_null($key)) {
            return $this->json;
        }

        return data_get($this->json, $key, $default);
    }

    /**
     * Get all of the files from the request.
     */
    public function allFiles(): array
    {
        $files = $this->files->all();

        return $this->convertedFiles = $this->convertedFiles ?? $this->convertUploadedFiles($files);
    }

    /**
     * Convert the given array of Symfony UploadedFiles to custom Laravel UploadedFiles.
     */
    protected function convertUploadedFiles(array $files): array
    {
        return array_map(function ($file) {
            if (is_null($file) || (is_array($file) && empty(array_filter($file)))) {
                return $file;
            }

            return is_array($file)
                        ? $this->convertUploadedFiles($file)
                        : $file;
        }, $files);
    }

    /**
     * Get the route handling the request.
     */
    public function route(?string $param = null, mixed $default = null): mixed
    {
        $route = call_user_func($this->getRouteResolver());

        if (is_null($route) || is_null($param)) {
            return $route;
        }

        return $route->parameter($param, $default);
    }

    /**
     * Get the route resolver callback.
     */
    public function getRouteResolver(): \Closure
    {
        return $this->routeResolver ?: function () {
            //
        };
    }

    /**
     * Set the route resolver callback.
     */
    public function setRouteResolver(\Closure $callback): static
    {
        $this->routeResolver = $callback;

        return $this;
    }

    /**
     * Get the user resolver callback.
     */
    public function getUserResolver(): \Closure
    {
        return $this->userResolver ?: function () {
            //
        };
    }

    /**
     * Set the user resolver callback.
     */
    public function setUserResolver(\Closure $callback): static
    {
        $this->userResolver = $callback;

        return $this;
    }

    /**
     * Get a header from the request.
     */
    public function header(?string $key = null, mixed $default = null): mixed
    {
        return $this->retrieveItem('headers', $key, $default);
    }

    /**
     * Get the bearer token from the request headers.
     */
    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization', '');

        if (Str::startsWith($header, 'Bearer ')) {
            return Str::substr($header, 7);
        }

        return null;
    }
}