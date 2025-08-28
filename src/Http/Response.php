<?php

namespace Viser\Http;

use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Illuminate\Support\Traits\Macroable;

class Response extends SymfonyResponse
{
    use Macroable;

    /**
     * The original content of the response.
     */
    public mixed $original = null;

    /**
     * The exception that triggered the error response (if applicable).
     */
    public ?\Throwable $exception = null;

    /**
     * Set the content on the response.
     */
    public function setContent(mixed $content): static
    {
        $this->original = $content;

        // If the content is "JSONable" we will set the appropriate header and convert
        // the content to JSON. This is useful when returning something like models
        // from routes that will be automatically transformed to their JSON form.
        if ($this->shouldBeJson($content)) {
            $this->header('Content-Type', 'application/json');

            $content = $this->morphToJson($content);

            if ($content === false) {
                throw new \InvalidArgumentException('Error encoding response content to JSON.');
            }
        }

        // If this content implements the "Renderable" contract then we will call the
        // render method on the object so we will avoid any "__toString" exceptions
        // that might be thrown and have their errors obscured by PHP's handling.
        elseif ($content instanceof \Illuminate\Contracts\Support\Renderable) {
            $content = $content->render();
        }

        parent::setContent($content);

        return $this;
    }

    /**
     * Morph the given content into JSON.
     */
    protected function morphToJson(mixed $content): string|false
    {
        if ($content instanceof \Illuminate\Contracts\Support\Jsonable) {
            return $content->toJson();
        } elseif ($content instanceof \Illuminate\Contracts\Support\Arrayable) {
            return json_encode($content->toArray());
        }

        return json_encode($content);
    }

    /**
     * Determine if the given content should be turned into JSON.
     */
    protected function shouldBeJson(mixed $content): bool
    {
        return $content instanceof \Illuminate\Contracts\Support\Jsonable ||
               $content instanceof \Illuminate\Contracts\Support\Arrayable ||
               is_array($content);
    }

    /**
     * Get the content of the response.
     */
    public function content(): string|false
    {
        return $this->getContent();
    }

    /**
     * Get the original response content.
     */
    public function getOriginalContent(): mixed
    {
        return $this->original;
    }

    /**
     * Set a header on the Response.
     */
    public function header(string $key, array|string $values, bool $replace = true): static
    {
        $this->headers->set($key, $values, $replace);

        return $this;
    }

    /**
     * Add an array of headers to the response.
     */
    public function withHeaders(array $headers): static
    {
        foreach ($headers as $key => $value) {
            $this->headers->set($key, $value);
        }

        return $this;
    }

    /**
     * Add a cookie to the response.
     */
    public function cookie(string $name, string $value, int $minutes = 0, ?string $path = null, ?string $domain = null, ?bool $secure = null, bool $httpOnly = true, bool $raw = false, ?string $sameSite = null): static
    {
        $cookie = new \Symfony\Component\HttpFoundation\Cookie(
            $name, $value, $minutes !== 0 ? time() + ($minutes * 60) : 0,
            $path, $domain, $secure, $httpOnly, $raw, $sameSite
        );

        $this->headers->setCookie($cookie);

        return $this;
    }

    /**
     * Expire a cookie when sending the response.
     */
    public function withoutCookie(string $name, ?string $path = null, ?string $domain = null): static
    {
        return $this->cookie($name, '', -2628000, $path, $domain);
    }

    /**
     * Set the exception to attach to the response.
     */
    public function withException(\Throwable $e): static
    {
        $this->exception = $e;

        return $this;
    }

    /**
     * Throws the response in a HttpResponseException instance.
     */
    public function throwResponse(): void
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException($this);
    }

    /**
     * Create a new JSON response instance.
     */
    public static function json(mixed $data = [], int $status = 200, array $headers = [], int $options = 0): static
    {
        return new static(json_encode($data, $options), $status, $headers);
    }

    /**
     * Create a new JSONP response instance.
     */
    public static function jsonp(string $callback, mixed $data = [], int $status = 200, array $headers = [], int $options = 0): static
    {
        return new static($callback.'('.json_encode($data, $options).');', $status, $headers);
    }

    /**
     * Create a new streamed response instance.
     */
    public static function stream(callable $callback, int $status = 200, array $headers = []): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return new \Symfony\Component\HttpFoundation\StreamedResponse($callback, $status, $headers);
    }

    /**
     * Create a new file download response.
     */
    public static function download(string $file, ?string $name = null, array $headers = [], ?string $disposition = 'attachment'): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $response = new \Symfony\Component\HttpFoundation\BinaryFileResponse($file, 200, $headers, true, $disposition);

        if (!is_null($name)) {
            return $response->setContentDisposition($disposition, $name, str_replace('%', '', \Illuminate\Support\Str::ascii($name)));
        }

        return $response;
    }

    /**
     * Create a new file response.
     */
    public static function file(string $file, array $headers = []): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return new \Symfony\Component\HttpFoundation\BinaryFileResponse($file, 200, $headers);
    }

    /**
     * Create a new redirect response to the given path.
     */
    public static function redirectTo(string $path, int $status = 302, array $headers = []): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        return new \Symfony\Component\HttpFoundation\RedirectResponse($path, $status, $headers);
    }

    /**
     * Create a new redirect response to a named route.
     */
    public static function redirectToRoute(string $route, array $parameters = [], int $status = 302, array $headers = []): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        return static::redirectTo(route($route, $parameters), $status, $headers);
    }

    /**
     * Create a new redirect response to a controller action.
     */
    public static function redirectToAction(string $action, array $parameters = [], int $status = 302, array $headers = []): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        return static::redirectTo(action($action, $parameters), $status, $headers);
    }

    /**
     * Create a new redirect response, while putting the current URL in the session.
     */
    public static function redirectGuest(string $path, int $status = 302, array $headers = []): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $response = static::redirectTo($path, $status, $headers);

        if (function_exists('session')) {
            session(['url.intended' => url()->current()]);
        }

        return $response;
    }

    /**
     * Create a new redirect response to the previously intended location.
     */
    public static function redirectToIntended(string $default = '/', int $status = 302, array $headers = []): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $path = session('url.intended', $default);

        if (function_exists('session')) {
            session()->forget('url.intended');
        }

        return static::redirectTo($path, $status, $headers);
    }
}