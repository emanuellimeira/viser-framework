<?php

namespace Viser\Security;

/**
 * Manages security features for the application.
 */
class SecurityManager
{
    /**
     * The application instance.
     */
    protected $app;

    /**
     * The CSRF token manager instance.
     */
    protected CsrfTokenManager $csrfManager;

    /**
     * Create a new security manager instance.
     */
    public function __construct($app = null)
    {
        $this->app = $app;
        $this->csrfManager = new CsrfTokenManager();
    }

    /**
     * Bootstrap the security features.
     */
    public function bootstrap(): void
    {
        $this->initializeSecurity();
        $this->setupCsrfProtection();
    }

    /**
     * Initialize basic security features.
     */
    protected function initializeSecurity(): void
    {
        // Set secure session configuration
        if (!session_id()) {
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_secure', $this->isSecure() ? '1' : '0');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Lax');
        }

        // Set security headers
        $this->setSecurityHeaders();
    }

    /**
     * Setup CSRF protection.
     */
    protected function setupCsrfProtection(): void
    {
        // Generate CSRF token if not exists
        if (!isset($_SESSION['_csrf_token'])) {
            if (!session_id()) {
                session_start();
            }
            $this->csrfManager->generateToken();
        }
    }

    /**
     * Set security headers.
     */
    protected function setSecurityHeaders(): void
    {
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header('X-XSS-Protection: 1; mode=block');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            
            if ($this->isSecure()) {
                header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
            }
        }
    }

    /**
     * Check if the connection is secure.
     */
    protected function isSecure(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || $_SERVER['SERVER_PORT'] == 443
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    }

    /**
     * Get the CSRF token manager.
     */
    public function getCsrfManager(): CsrfTokenManager
    {
        return $this->csrfManager;
    }

    /**
     * Generate a new CSRF token.
     */
    public function generateCsrfToken(): string
    {
        return $this->csrfManager->generateToken();
    }

    /**
     * Validate a CSRF token.
     */
    public function validateCsrfToken(string $token): bool
    {
        return $this->csrfManager->validateToken($token);
    }

    /**
     * Sanitize input data.
     */
    public function sanitizeInput($data)
    {
        if (is_array($data)) {
            return array_map([$this, 'sanitizeInput'], $data);
        }
        
        if (is_string($data)) {
            return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        }
        
        return $data;
    }

    /**
     * Hash a password securely.
     */
    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID);
    }

    /**
     * Verify a password against a hash.
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}