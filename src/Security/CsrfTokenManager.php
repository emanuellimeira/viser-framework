<?php

namespace Viser\Security;

/**
 * Manages CSRF tokens for security.
 */
class CsrfTokenManager
{
    private string $sessionKey = '_csrf_token';
    private int $tokenLength = 32;

    /**
     * Generate a new CSRF token.
     *
     * @return string
     */
    public function generateToken(): string
    {
        $token = bin2hex(random_bytes($this->tokenLength));
        $this->storeToken($token);
        return $token;
    }

    /**
     * Get the current CSRF token.
     *
     * @return string|null
     */
    public function getToken(): ?string
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        return $_SESSION[$this->sessionKey] ?? null;
    }

    /**
     * Validate a CSRF token.
     *
     * @param string $token
     * @return bool
     */
    public function validateToken(string $token): bool
    {
        $storedToken = $this->getToken();
        
        if (!$storedToken) {
            return false;
        }
        
        return hash_equals($storedToken, $token);
    }

    /**
     * Store the token in session.
     *
     * @param string $token
     * @return void
     */
    private function storeToken(string $token): void
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        $_SESSION[$this->sessionKey] = $token;
    }

    /**
     * Clear the CSRF token.
     *
     * @return void
     */
    public function clearToken(): void
    {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        unset($_SESSION[$this->sessionKey]);
    }

    /**
     * Get or generate a token.
     *
     * @return string
     */
    public function token(): string
    {
        $token = $this->getToken();
        
        if (!$token) {
            $token = $this->generateToken();
        }
        
        return $token;
    }
}