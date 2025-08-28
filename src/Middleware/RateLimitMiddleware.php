<?php

namespace Viser\Middleware;

use Viser\Http\Request;
use Viser\Http\Response;

/**
 * Rate limiting middleware to prevent abuse.
 */
class RateLimitMiddleware implements MiddlewareInterface
{
    private int $maxAttempts;
    private int $decayMinutes;
    private string $keyPrefix;

    public function __construct(int $maxAttempts = 60, int $decayMinutes = 1, string $keyPrefix = 'rate_limit')
    {
        $this->maxAttempts = $maxAttempts;
        $this->decayMinutes = $decayMinutes;
        $this->keyPrefix = $keyPrefix;
    }

    /**
     * Handle rate limiting.
     *
     * @param Request $request
     * @param callable $next
     * @return Response
     */
    public function handle(Request $request, callable $next): Response
    {
        $key = $this->resolveRequestSignature($request);
        $attempts = $this->getAttempts($key);
        
        if ($attempts >= $this->maxAttempts) {
            $retryAfter = $this->getRetryAfter($key);
            
            return new Response(
                json_encode([
                    'error' => 'Too Many Requests',
                    'retry_after' => $retryAfter
                ]),
                429,
                [
                    'Content-Type' => 'application/json',
                    'Retry-After' => (string) $retryAfter,
                    'X-RateLimit-Limit' => (string) $this->maxAttempts,
                    'X-RateLimit-Remaining' => '0',
                    'X-RateLimit-Reset' => (string) (time() + $retryAfter)
                ]
            );
        }

        $this->incrementAttempts($key);
        
        $response = $next($request);
        
        // Add rate limit headers to response
        $remaining = max(0, $this->maxAttempts - $this->getAttempts($key));
        $response->setHeader('X-RateLimit-Limit', (string) $this->maxAttempts);
        $response->setHeader('X-RateLimit-Remaining', (string) $remaining);
        $response->setHeader('X-RateLimit-Reset', (string) (time() + ($this->decayMinutes * 60)));
        
        return $response;
    }

    /**
     * Resolve request signature for rate limiting.
     *
     * @param Request $request
     * @return string
     */
    private function resolveRequestSignature(Request $request): string
    {
        $ip = $request->getClientIp();
        $route = $request->path();
        
        return $this->keyPrefix . ':' . sha1($ip . '|' . $route);
    }

    /**
     * Get the number of attempts for the given key.
     *
     * @param string $key
     * @return int
     */
    private function getAttempts(string $key): int
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $data = $_SESSION[$key] ?? null;
        
        if (!$data || $data['expires_at'] < time()) {
            return 0;
        }
        
        return $data['attempts'] ?? 0;
    }

    /**
     * Increment the attempts for the given key.
     *
     * @param string $key
     * @return void
     */
    private function incrementAttempts(string $key): void
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $expiresAt = time() + ($this->decayMinutes * 60);
        $attempts = $this->getAttempts($key) + 1;
        
        $_SESSION[$key] = [
            'attempts' => $attempts,
            'expires_at' => $expiresAt
        ];
    }

    /**
     * Get the retry after time in seconds.
     *
     * @param string $key
     * @return int
     */
    private function getRetryAfter(string $key): int
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $data = $_SESSION[$key] ?? null;
        
        if (!$data) {
            return $this->decayMinutes * 60;
        }
        
        return max(0, $data['expires_at'] - time());
    }
}