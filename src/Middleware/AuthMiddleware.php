<?php

namespace Viser\Middleware;

use Viser\Http\Request;
use Viser\Http\Response;

/**
 * Authentication middleware.
 */
class AuthMiddleware implements MiddlewareInterface
{
    private string $redirectTo;
    private string $sessionKey;

    public function __construct(string $redirectTo = '/login', string $sessionKey = 'user_id')
    {
        $this->redirectTo = $redirectTo;
        $this->sessionKey = $sessionKey;
    }

    /**
     * Handle authentication check.
     *
     * @param Request $request
     * @param callable $next
     * @return Response
     */
    public function handle(Request $request, callable $next): Response
    {
        if (!isset($_SESSION)) {
            session_start();
        }

        // Check if user is authenticated
        if (!isset($_SESSION[$this->sessionKey]) || empty($_SESSION[$this->sessionKey])) {
            // If it's an AJAX request, return JSON response
            if ($request->isAjax()) {
                return new Response(
                    json_encode(['error' => 'Unauthenticated']),
                    401,
                    ['Content-Type' => 'application/json']
                );
            }

            // Redirect to login page
            return new Response('', 302, ['Location' => $this->redirectTo]);
        }

        return $next($request);
    }

    /**
     * Set the redirect URL for unauthenticated users.
     *
     * @param string $url
     * @return self
     */
    public function redirectTo(string $url): self
    {
        $this->redirectTo = $url;
        return $this;
    }

    /**
     * Set the session key to check for authentication.
     *
     * @param string $key
     * @return self
     */
    public function sessionKey(string $key): self
    {
        $this->sessionKey = $key;
        return $this;
    }
}