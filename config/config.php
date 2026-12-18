<?php
/**
 * Configuration Loader
 * Loads environment variables from .env file
 * Provides typed access to configuration values
 */

// Prevent direct access
if (!defined('DREAMS_CONFIG_LOADED')) {
    define('DREAMS_CONFIG_LOADED', true);

    // Load .env file
    $envPath = __DIR__ . '/../.env';
    if (file_exists($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            // Skip comments
            if (str_starts_with($line, '#')) continue;

            // Parse KEY=VALUE
            if (strpos($line, '=') !== false) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // Remove inline comments
                if (strpos($value, '#') !== false) {
                    $value = trim(substr($value, 0, strpos($value, '#')));
                }

                // Remove surrounding quotes
                $value = trim($value, '"\'');

                // Don't override existing env vars (allows Docker/production override)
                if (!isset($_ENV[$key]) && !isset($_SERVER[$key]) && getenv($key) === false) {
                    putenv("$key=$value");
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
    }
}

/**
 * Get env variable with type casting and default
 */
function env(string $key, $default = null) {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key) ?? false;

    if ($value === false) return $default;

    // Boolean casting
    if (in_array(strtolower($value), ['true', 'false'], true)) {
        return strtolower($value) === 'true';
    }

    // Integer casting
    if (ctype_digit($value) || (str_starts_with($value, '-') && ctype_digit(substr($value, 1)))) {
        return (int)$value;
    }

    // Float casting
    if (is_numeric($value) && strpos($value, '.') !== false) {
        return (float)$value;
    }

    return $value;
}

/**
 * Get required env variable (throws if missing)
 */
function envRequired(string $key) {
    $value = env($key);
    if ($value === null || $value === '') {
        throw new RuntimeException("Required environment variable '$key' is not set");
    }
    return $value;
}

/**
 * Database configuration array
 */
function dbConfig(): array {
    return [
        'host' => envRequired('DB_HOST'),
        'port' => env('DB_PORT', 3306),
        'dbname' => envRequired('DB_NAME'),
        'username' => envRequired('DB_USER'),
        'password' => env('DB_PASSWORD', ''), // Allow empty for XAMPP default root
        'charset' => 'utf8mb4',
    ];
}

/**
 * Stripe configuration
 */
function stripeConfig(): array {
    return [
        'secret_key' => envRequired('STRIPE_SECRET_KEY'),
        'public_key' => envRequired('STRIPE_PUBLIC_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ];
}

/**
 * SMTP configuration
 */
function smtpConfig(): array {
    return [
        'host' => env('SMTP_HOST', 'smtp.gmail.com'),
        'port' => env('SMTP_PORT', 587),
        'username' => envRequired('SMTP_USERNAME'),
        'password' => envRequired('SMTP_PASSWORD'),
        'from_email' => env('SMTP_FROM_EMAIL', env('SMTP_USERNAME')),
        'from_name' => env('SMTP_FROM_NAME', 'Dreams'),
    ];
}

/**
 * Encryption configuration
 */
function encryptionConfig(): array {
    $key = envRequired('ENCRYPTION_KEY');

    // Support both base64 and raw 32-byte keys
    if (strlen($key) === 44 && base64_decode($key, true) !== false) {
        $key = base64_decode($key);
    }

    if (strlen($key) !== 32) {
        throw new RuntimeException('ENCRYPTION_KEY must be 32 bytes (base64 encoded or raw)');
    }

    return [
        'key' => $key,
        'method' => 'AES-256-GCM',
    ];
}

/**
 * Application configuration
 */
function appConfig(): array {
    return [
        'env' => env('APP_ENV', 'production'),
        'debug' => env('APP_DEBUG', false),
        'site_url' => env('SITE_URL', 'https://dreams-store.pt'),
        'session_lifetime' => env('SESSION_LIFETIME', 7200),
        'csrf_secret' => envRequired('CSRF_SECRET'),
        'rate_limit_login' => env('RATE_LIMIT_LOGIN', 5),
        'rate_limit_window' => env('RATE_LIMIT_WINDOW', 300),
    ];
}

/**
 * Initialize secure session configuration
 */
function initSecureSession(): void {
    $config = appConfig();
    $isProduction = ($config['env'] ?? 'production') === 'production';

    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_secure', $isProduction ? '1' : '0');
        ini_set('session.cookie_samesite', $isProduction ? 'Strict' : 'Lax');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.gc_maxlifetime', (string)$config['session_lifetime']);
        session_set_cookie_params([
            'lifetime' => $config['session_lifetime'],
            'path' => '/',
            'domain' => '',
            'secure' => $isProduction,
            'httponly' => true,
            'samesite' => $isProduction ? 'Strict' : 'Lax',
        ]);
        session_start();
    }
}

/**
 * Generate CSRF token
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Add security headers
 */
function addSecurityHeaders(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

    // CSP - adjust as needed for your assets
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://js.stripe.com; " .
           "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; " .
           "font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com https://assets-persist.lovart.ai; " .
           "img-src 'self' data: https:; " .
           "connect-src 'self' https://api.stripe.com; " .
           "frame-src https://js.stripe.com https://hooks.stripe.com; " .
           "frame-ancestors 'none'; " .
           "base-uri 'self'; " .
           "form-action 'self'";
    header("Content-Security-Policy: $csp");
}

/**
 * Rate limiting helper
 */
function checkRateLimit(string $action, string $identifier, int $maxAttempts = 5, int $windowSeconds = 300): bool {
    $key = "rate_limit_{$action}_{$identifier}";
    $now = time();

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [];
    }

    // Clean old entries
    $_SESSION[$key] = array_filter($_SESSION[$key], fn($ts) => $now - $ts < $windowSeconds);

    if (count($_SESSION[$key]) >= $maxAttempts) {
        return false;
    }

    $_SESSION[$key][] = $now;
    return true;
}